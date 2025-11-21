# boot.py - Runs on boot-up
import network
import time
import machine
from machine import Pin

# --- CONFIGURATION ---
# LAN8720 Pins for Generic ESP32 (Check your board!)
# Power: 16, MDC: 23, MDIO: 18, Type: PHY_LAN8720, Clock: GPIO17
LAN_MDC = 23
LAN_MDIO = 18
LAN_POWER = 16
LAN_PHY_TYPE = network.PHY_LAN8720
LAN_PHY_ADDR = 1

# WiFi Fallback
WIFI_SSID = "YOUR_WIFI_SSID"
WIFI_PASS = "YOUR_WIFI_PASSWORD"
AP_SSID = "SmartBilliardAP"
AP_PASS = "password"

def do_connect():
    # 1. Try LAN
    print("Initializing LAN...")
    try:
        lan = network.LAN(mdc=Pin(LAN_MDC), mdio=Pin(LAN_MDIO), power=Pin(LAN_POWER),
                          phy_type=LAN_PHY_TYPE, phy_addr=LAN_PHY_ADDR)
        lan.active(True)
        
        print("Waiting for LAN...")
        for _ in range(50): # Wait 5 seconds
            if lan.isconnected():
                print("LAN Connected:", lan.ifconfig())
                return True
            time.sleep(0.1)
        print("LAN not connected.")
        lan.active(False)
    except Exception as e:
        print("LAN Init Failed:", e)

    # 2. Try WiFi
    print("Initializing WiFi...")
    wlan = network.WLAN(network.STA_IF)
    wlan.active(True)
    if not wlan.isconnected():
        print('Connecting to network...')
        wlan.connect(WIFI_SSID, WIFI_PASS)
        for _ in range(100): # Wait 10 seconds
            if wlan.isconnected():
                print('WiFi Connected:', wlan.ifconfig())
                return True
            time.sleep(0.1)
            
    if wlan.isconnected():
        print('WiFi Connected:', wlan.ifconfig())
        return True

    # 3. Fallback to AP
    print("Network failed. Starting AP...")
    ap = network.WLAN(network.AP_IF)
    ap.active(True)
    ap.config(essid=AP_SSID, password=AP_PASS)
    print('AP Active:', ap.ifconfig())
    return False

# Run connection
do_connect()
