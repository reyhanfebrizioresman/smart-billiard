#include <WiFi.h>
#include <ETH.h> // Built-in for ESP32
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <time.h>
#include <WiFiManager.h> // Install via Library Manager: "WiFiManager" by tzapu

// --- CONFIGURATION ---
// const char* ssid = "YOUR_WIFI_SSID"; // REMOVED: Using WiFiManager
// const char* password = "YOUR_WIFI_PASSWORD"; // REMOVED: Using WiFiManager
const char* serverBaseUrl = "http://192.168.1.8/api"; // Updated to your laptop IP (Sail uses port 80)
String macAddress;
bool ethConnected = false;

// --- STRUCTURES ---
struct ChannelConfig {
  int channel;
  int gpio;
  String type;
  bool active;
  String logic;
  int table_id;
};

struct ActiveTimer {
  int channel;
  unsigned long endTime; // Unix timestamp
  unsigned long warnTime; // Unix timestamp
  bool warningTriggered;
};

struct GlobalSettings {
  int warning_before_minutes;
  std::vector<int> blink_pattern;
  std::vector<int> beep_pattern;
};

// --- GLOBALS ---
std::vector<ChannelConfig> channels;
std::vector<ActiveTimer> timers;
GlobalSettings globalSettings;
int deviceId = -1;
int pollInterval = 3000; // ms
unsigned long lastPollTime = 0;
unsigned long lastStateSendTime = 0;

// --- FUNCTION PROTOTYPES ---
void setupPins();
void fetchConfig();
void pollCommands();
void updateTimers();
void sendState(int channel, String state, int remaining);
void setChannelState(int channel, bool state);
void triggerWarning(int channel);

// --- ETHERNET EVENTS ---
void WiFiEvent(WiFiEvent_t event) {
  switch (event) {
    case ARDUINO_EVENT_ETH_START:
      Serial.println("ETH Started");
      ETH.setHostname("esp32-ethernet");
      break;
    case ARDUINO_EVENT_ETH_CONNECTED:
      Serial.println("ETH Connected");
      break;
    case ARDUINO_EVENT_ETH_GOT_IP:
      Serial.print("ETH MAC: ");
      Serial.print(ETH.macAddress());
      Serial.print(", IPv4: ");
      Serial.println(ETH.localIP());
      ethConnected = true;
      macAddress = ETH.macAddress();
      break;
    case ARDUINO_EVENT_ETH_DISCONNECTED:
      Serial.println("ETH Disconnected");
      ethConnected = false;
      break;
    case ARDUINO_EVENT_ETH_STOP:
      Serial.println("ETH Stopped");
      ethConnected = false;
      break;
    default:
      break;
  }
}

void setup() {
  Serial.begin(115200);
  
  // 1. Try Ethernet First (LAN8720)
  // Pin config for standard LAN8720 on generic ESP32 boards (Check your board schematics!)
  // ADDR: 1, POWER: 16, MDC: 23, MDIO: 18, TYPE: ETH_PHY_LAN8720, CLK: ETH_CLOCK_GPIO17_OUT
  WiFi.onEvent(WiFiEvent);
  ETH.begin(); 
  
  // Give it a moment to connect
  unsigned long startAttempt = millis();
  while (!ethConnected && millis() - startAttempt < 5000) {
    delay(100);
  }

  if (ethConnected) {
    Serial.println("Using Ethernet Connection");
  } else {
    Serial.println("Ethernet not connected. Falling back to WiFiManager...");
    
    // 2. Fallback to WiFiManager
    WiFiManager wm;
    
    // Automatically connect using saved credentials,
    // if connection fails, it starts an access point with the specified name
    // "AutoConnectAP", password "password"
    bool res = wm.autoConnect("SmartBilliardAP", "password");

    if(!res) {
        Serial.println("Failed to connect");
        // ESP.restart();
    } 
    else {
        //if you get here you have connected to the WiFi    
        Serial.println("connected...yeey :)");
        macAddress = WiFi.macAddress();
        Serial.println("WiFi MAC: " + macAddress);
    }
  }

  // Init Time
  configTime(7 * 3600, 0, "pool.ntp.org", "time.nist.gov");

  // Fetch Config
  fetchConfig();
}

void loop() {
  unsigned long now = millis();

  // Poll Commands
  if (now - lastPollTime > pollInterval) {
    pollCommands();
    lastPollTime = now;
  }

  // Update Timers
  updateTimers();
}

// --- IMPLEMENTATION ---

void fetchConfig() {
  if (!ethConnected && WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  String url = String(serverBaseUrl) + "/devices/config?mac=" + macAddress;
  http.begin(url);
  
  int httpCode = http.GET();
  if (httpCode == 200) {
    String payload = http.getString();
    DynamicJsonDocument doc(4096);
    deserializeJson(doc, payload);

    deviceId = doc["device_id"];
    pollInterval = doc["poll_interval"].as<int>() * 1000;

    // Parse Channels
    channels.clear();
    JsonArray channelsJson = doc["channels"];
    for (JsonObject c : channelsJson) {
      ChannelConfig cc;
      cc.channel = c["channel"];
      cc.gpio = c["gpio"];
      cc.type = c["type"].as<String>();
      cc.active = c["active"];
      cc.logic = c["logic"].as<String>();
      cc.table_id = c["table_id"];
      channels.push_back(cc);
    }

    // Parse Global Settings
    globalSettings.warning_before_minutes = doc["global_settings"]["warning_before_minutes"];
    
    globalSettings.blink_pattern.clear();
    JsonArray blink = doc["global_settings"]["blink_pattern"];
    for(int t : blink) globalSettings.blink_pattern.push_back(t);

    globalSettings.beep_pattern.clear();
    JsonArray beep = doc["global_settings"]["beep_pattern"];
    for(int t : beep) globalSettings.beep_pattern.push_back(t);

    setupPins();
  } else {
    Serial.println("Failed to fetch config");
  }
  http.end();
}

void setupPins() {
  for (const auto& ch : channels) {
    if (ch.active) {
      pinMode(ch.gpio, OUTPUT);
      // Default OFF
      setChannelState(ch.channel, false);
    }
  }
}

void pollCommands() {
  if (deviceId == -1) return;
  
  static int lastCommandId = 0;
  HTTPClient http;
  String url = String(serverBaseUrl) + "/devices/" + String(deviceId) + "/commands?since=" + String(lastCommandId);
  http.begin(url);

  int httpCode = http.GET();
  if (httpCode == 200) {
    String payload = http.getString();
    DynamicJsonDocument doc(2048);
    deserializeJson(doc, payload);
    JsonArray commands = doc.as<JsonArray>();

    for (JsonObject cmd : commands) {
      int id = cmd["id"];
      int channel = cmd["channel"];
      String action = cmd["action"].as<String>();
      JsonObject payload = cmd["payload"];

      if (id > lastCommandId) lastCommandId = id;

      if (action == "ON") {
        String untilStr = payload["until"].as<String>();
        // Simple parsing for now, assuming server sends timestamp or duration
        // For robustness, better to send duration in seconds or unix timestamp
        // Here assuming payload has 'duration' in seconds for simplicity in this demo
        // OR 'until' as ISO string. Parsing ISO on ESP32 is heavy, let's rely on duration if possible
        // But prompt said "until": "2025-11-20T23:30"
        
        // Let's use a helper or assume server sends unix timestamp for easier handling?
        // The prompt example showed ISO string.
        // We will use a simplified approach: Server should ideally send unix timestamp.
        // If we must parse ISO, we need strptime.
        
        struct tm tm;
        strptime(untilStr.c_str(), "%Y-%m-%dT%H:%M:%S", &tm);
        time_t endTime = mktime(&tm);
        
        // Add to timers
        bool found = false;
        for (auto& t : timers) {
          if (t.channel == channel) {
            t.endTime = endTime;
            t.warnTime = endTime - (globalSettings.warning_before_minutes * 60);
            t.warningTriggered = false;
            found = true;
            break;
          }
        }
        if (!found) {
          ActiveTimer t;
          t.channel = channel;
          t.endTime = endTime;
          t.warnTime = endTime - (globalSettings.warning_before_minutes * 60);
          t.warningTriggered = false;
          timers.push_back(t);
        }

        setChannelState(channel, true);
        sendState(channel, "ON", endTime - time(NULL));
      } 
      else if (action == "OFF") {
        // Remove timer
        for (auto it = timers.begin(); it != timers.end(); ) {
          if (it->channel == channel) {
            it = timers.erase(it);
          } else {
            ++it;
          }
        }
        setChannelState(channel, false);
        sendState(channel, "OFF", 0);
      }
    }
  }
  http.end();
}

void updateTimers() {
  time_t now = time(NULL);
  
  for (auto it = timers.begin(); it != timers.end(); ) {
    if (now >= it->endTime) {
      // Time up!
      setChannelState(it->channel, false);
      sendState(it->channel, "OFF", 0);
      it = timers.erase(it);
    } else {
      // Check warning
      if (now >= it->warnTime && !it->warningTriggered) {
        triggerWarning(it->channel);
        it->warningTriggered = true;
      }
      
      // Periodic update every minute?
      // For now, just keep it simple
      ++it;
    }
  }
}

void setChannelState(int channelNum, bool state) {
  for (const auto& ch : channels) {
    if (ch.channel == channelNum) {
      int pinState = (ch.logic == "HIGH_ON") ? (state ? HIGH : LOW) : (state ? LOW : HIGH);
      digitalWrite(ch.gpio, pinState);
      Serial.printf("Channel %d set to %s\n", channelNum, state ? "ON" : "OFF");
    }
  }
}

void triggerWarning(int channelNum) {
  Serial.printf("Warning for channel %d\n", channelNum);
  // Blink logic (blocking for simplicity, but non-blocking is better)
  // Using the pattern from settings
  for (const auto& ch : channels) {
    if (ch.channel == channelNum) {
       // Simple blink based on pattern
       for (size_t i = 0; i < globalSettings.blink_pattern.size(); i++) {
         bool on = (i % 2 == 0); // Toggle
         setChannelState(channelNum, !on); // Blink OFF then ON? Or ON then OFF?
         // Usually warning means blink OFF briefly
         delay(globalSettings.blink_pattern[i]);
       }
       // Restore state (ON)
       setChannelState(channelNum, true);
    }
  }
}

void sendState(int channel, String state, int remaining) {
  if ((!ethConnected && WiFi.status() != WL_CONNECTED) || deviceId == -1) return;

  HTTPClient http;
  String url = String(serverBaseUrl) + "/devices/" + String(deviceId) + "/state";
  http.begin(url);
  http.addHeader("Content-Type", "application/json");

  StaticJsonDocument<200> doc;
  doc["channel"] = channel;
  doc["state"] = state;
  doc["remaining_seconds"] = remaining;

  String requestBody;
  serializeJson(doc, requestBody);

  http.POST(requestBody);
  http.end();
}
