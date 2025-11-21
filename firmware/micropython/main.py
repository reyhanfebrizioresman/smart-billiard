# main.py - Runs after boot.py
import urequests
import ujson
import time
import machine
import ntptime
from machine import Pin

# --- CONFIGURATION ---
SERVER_BASE_URL = "http://192.168.1.8/api" # Updated to your laptop IP (Sail uses port 80)
POLL_INTERVAL = 3 # seconds

# --- GLOBALS ---
mac_address = ""
device_id = -1
channels = [] # List of dicts
timers = [] # List of dicts
global_settings = {}
last_poll_time = 0
last_command_id = 0

def get_mac_address():
    import network
    import ubinascii
    
    # Try to get MAC from active interface
    try:
        lan = network.LAN()
        if lan.active():
            mac_bytes = lan.config('mac')
            return ubinascii.hexlify(mac_bytes, ':').decode().upper()
    except:
        pass
    
    # Fallback to WLAN
    wlan = network.WLAN(network.STA_IF)
    mac_bytes = wlan.config('mac')
    return ubinascii.hexlify(mac_bytes, ':').decode().upper()

def fetch_config():
    global device_id, channels, global_settings, POLL_INTERVAL
    try:
        # Get local IP
        import network
        local_ip = ""
        try:
            lan = network.LAN()
            if lan.active() and lan.isconnected():
                local_ip = lan.ifconfig()[0]
        except:
            pass
        
        if not local_ip:
            wlan = network.WLAN(network.STA_IF)
            if wlan.active() and wlan.isconnected():
                local_ip = wlan.ifconfig()[0]
        
        url = f"{SERVER_BASE_URL}/devices/config?mac={mac_address}&ip={local_ip}"
        print("Fetching config from:", url)
        res = urequests.get(url)
        if res.status_code == 200:
            data = res.json()
            device_id = data['device_id']
            POLL_INTERVAL = data['poll_interval']
            
            # Parse Channels
            channels.clear()
            for c in data['channels']:
                channels.append({
                    'channel': c['channel'],
                    'gpio': c['gpio'],
                    'type': c['type'],
                    'active': c['active'],
                    'logic': c['logic'],
                    'pin_obj': Pin(c['gpio'], Pin.OUT) if c['active'] else None
                })
                # Set initial state OFF
                if c['active']:
                    set_channel_state(c['channel'], False)

            # Parse Settings
            global_settings['warning_before_minutes'] = data['global_settings']['warning_before_minutes']
            global_settings['blink_pattern'] = data['global_settings']['blink_pattern']
            global_settings['beep_pattern'] = data['global_settings']['beep_pattern']
            
            print("Config fetched successfully. Device ID:", device_id)
        else:
            print("Failed to fetch config:", res.status_code)
        res.close()
    except Exception as e:
        print("Config Fetch Error:", e)

def set_channel_state(channel_num, state):
    for c in channels:
        if c['channel'] == channel_num and c['active']:
            pin = c['pin_obj']
            # Logic: HIGH_ON means True -> 1, False -> 0
            # LOW_ON means True -> 0, False -> 1
            val = 0
            if c['logic'] == 'HIGH_ON':
                val = 1 if state else 0
            else:
                val = 0 if state else 1
            
            pin.value(val)
            print(f"Channel {channel_num} set to {state} (Pin {c['gpio']} -> {val})")

def send_state(channel, state, remaining):
    try:
        url = f"{SERVER_BASE_URL}/devices/{device_id}/state"
        data = {
            'channel': channel,
            'state': state,
            'remaining_seconds': remaining
        }
        res = urequests.post(url, json=data)
        res.close()
    except Exception as e:
        print("Send State Error:", e)

def trigger_warning(channel_num):
    print(f"Warning for channel {channel_num}")
    pattern = global_settings.get('blink_pattern', [500, 500])
    
    for c in channels:
        if c['channel'] == channel_num and c['active']:
            # Blocking blink for simplicity
            for duration in pattern:
                # Toggle state
                curr = c['pin_obj'].value()
                c['pin_obj'].value(not curr)
                time.sleep_ms(duration)
            # Restore ON
            set_channel_state(channel_num, True)

def poll_commands():
    global last_command_id
    if device_id == -1: return

    try:
        url = f"{SERVER_BASE_URL}/devices/{device_id}/commands?since={last_command_id}"
        res = urequests.get(url)
        if res.status_code == 200:
            cmds = res.json()
            for cmd in cmds:
                cid = cmd['id']
                if cid > last_command_id: last_command_id = cid
                
                action = cmd['action']
                channel = cmd['channel']
                payload = cmd['payload']
                
                if action == 'ON':
                    until_str = payload.get('until')
                    # Parse ISO string manually or assume server sends unix timestamp
                    # For MicroPython, let's assume we calculate duration from 'until' or use a 'duration' field if available
                    # To be robust, we need to parse "2025-11-20T23:30:00"
                    # Simplified: Let's assume server time and device time are synced via NTP
                    
                    # Parsing ISO8601 in MicroPython
                    # YYYY-MM-DDTHH:MM:SS
                    # We need to convert this to timestamp
                    
                    try:
                        # Quick and dirty parser
                        dt = until_str.split('T')
                        date_parts = [int(x) for x in dt[0].split('-')]
                        time_parts = [int(x) for x in dt[1].split(':')]
                        # mktime needs (year, month, mday, hour, minute, second, weekday, yearday)
                        # weekday/yearday can be 0
                        tm = (date_parts[0], date_parts[1], date_parts[2], time_parts[0], time_parts[1], time_parts[2], 0, 0)
                        end_time = time.mktime(tm)
                        
                        # Add/Update Timer
                        found = False
                        for t in timers:
                            if t['channel'] == channel:
                                t['end_time'] = end_time
                                t['warn_time'] = end_time - (global_settings['warning_before_minutes'] * 60)
                                t['warning_triggered'] = False
                                found = True
                                break
                        if not found:
                            timers.append({
                                'channel': channel,
                                'end_time': end_time,
                                'warn_time': end_time - (global_settings['warning_before_minutes'] * 60),
                                'warning_triggered': False
                            })
                            
                        set_channel_state(channel, True)
                        send_state(channel, "ON", int(end_time - time.time()))
                        
                    except Exception as parse_err:
                        print("Date Parse Error:", parse_err)

                elif action == 'OFF':
                    # Remove timer
                    for i in range(len(timers) - 1, -1, -1):
                        if timers[i]['channel'] == channel:
                            del timers[i]
                    set_channel_state(channel, False)
                    send_state(channel, "OFF", 0)
                    
        res.close()
    except Exception as e:
        print("Poll Commands Error:", e)

def update_timers():
    now = time.time()
    for i in range(len(timers) - 1, -1, -1):
        t = timers[i]
        if now >= t['end_time']:
            # Time Up
            set_channel_state(t['channel'], False)
            send_state(t['channel'], "OFF", 0)
            del timers[i]
        else:
            # Check Warning
            if now >= t['warn_time'] and not t['warning_triggered']:
                trigger_warning(t['channel'])
                t['warning_triggered'] = True

# --- MAIN LOOP ---
try:
    mac_address = get_mac_address()
    print("MAC Address:", mac_address)
    
    # Print IP Address
    import network
    try:
        lan = network.LAN()
        if lan.active() and lan.isconnected():
            print("LAN IP:", lan.ifconfig()[0])
    except:
        pass
    
    wlan = network.WLAN(network.STA_IF)
    if wlan.active() and wlan.isconnected():
        print("WiFi IP:", wlan.ifconfig()[0])
    
    # Sync Time
    try:
        ntptime.settime()
        print("Time synced:", time.localtime())
    except:
        print("Time sync failed")

    fetch_config()
    
    while True:
        now = time.time()
        
        if now - last_poll_time > POLL_INTERVAL:
            poll_commands()
            last_poll_time = now
            
        update_timers()
        time.sleep(0.1)
        
except Exception as e:
    print("Main Loop Error:", e)
    # machine.reset()
