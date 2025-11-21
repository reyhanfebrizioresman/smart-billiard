# Smart Billiard Table Lighting System

A dynamic lighting control system for billiard tables, powered by **Laravel 10** (Backend) and **ESP32** (Firmware).

## Features
-   **Centralized Management**: Manage devices, tables, and bookings via a web-based Admin Panel (Filament).
-   **Dynamic Control**: Lights turn on automatically when a booking starts and turn off when it ends.
-   **Warning System**: Lights blink/beep when time is about to expire.
-   **Dual Firmware Support**: Choose between **C++ (Arduino)** or **MicroPython** for the ESP32.
-   **Flexible Connectivity**: Supports **Ethernet (LAN8720)** and **WiFi** (with Auto-Connect AP fallback).

---

## 1. Backend Setup (Laravel)

The backend is containerized using **Laravel Sail** (Docker).

### Prerequisites
-   Docker Desktop installed and running.

### Installation
1.  **Start the Application**:
    ```bash
    ./vendor/bin/sail up -d
    ```
2.  **Run Migrations & Seed Database**:
    ```bash
    ./vendor/bin/sail artisan migrate:fresh --seed
    ```
    *This creates an Admin user and sample data.*

3.  **Access the Admin Panel**:
    -   **URL**: `http://localhost:8000/admin`
    -   **Email**: `admin@example.com`
    -   **Password**: `password`

---

## 2. Firmware Setup (ESP32)

You can choose either **C++** or **MicroPython**.

### Important: Server IP Configuration
**CRITICAL**: You must update the firmware with your computer's local IP address (e.g., `192.168.1.8`).
-   The ESP32 needs to know where to send data.
-   `localhost` will **NOT** work on the ESP32 (because `localhost` refers to the ESP32 itself).

### Option A: MicroPython (Recommended)
1.  **Requirements**: VS Code (Pymakr) or Thonny IDE.
2.  **Files**: Located in `firmware/micropython/`.
    -   `boot.py`: Handles Network (LAN -> WiFi -> AP).
    -   `main.py`: Main application logic.
3.  **Configuration**:
    -   Open `main.py`.
    -   Update `SERVER_BASE_URL` to your computer's IP:
        ```python
        SERVER_BASE_URL = "http://192.168.1.8:8000/api"
        ```
    -   (Optional) Open `boot.py` to set a fallback WiFi SSID/Password.
4.  **Upload**: Upload both files to the ESP32.

### Option B: C++ (Arduino IDE)
1.  **Requirements**: Arduino IDE with `ESP32` board support.
2.  **Libraries**: Install `ArduinoJson` and `WiFiManager` (by tzapu).
3.  **File**: `firmware/SmartBilliard/SmartBilliard.ino`.
4.  **Configuration**:
    -   Update `serverBaseUrl` to your computer's IP:
        ```cpp
        const char* serverBaseUrl = "http://192.168.1.8:8000/api";
        ```
5.  **Upload**: Select your board (e.g., DOIT ESP32 DEVKIT V1) and upload.

---

## 3. Usage Guide

### Step 1: Get MAC Address from ESP32

**IMPORTANT**: You need the ESP32's MAC Address to register it in the system.

#### For MicroPython:
1.  Open **Thonny IDE** or your serial terminal.
2.  Connect to the ESP32 (select the correct COM port).
3.  Press the **RESET** button on the ESP32.
4.  Look for a line like:
    ```
    MAC Address: AA:BB:CC:DD:EE:FF
    ```
5.  Copy this MAC Address.

#### For C++ (Arduino):
1.  Open **Arduino IDE**.
2.  Go to **Tools** → **Serial Monitor** (or press `Ctrl+Shift+M`).
3.  Set baud rate to **115200**.
4.  Press the **RESET** button on the ESP32.
5.  Look for a line like:
    ```
    MAC: AA:BB:CC:DD:EE:FF
    ```
    or
    ```
    ETH MAC: AA:BB:CC:DD:EE:FF
    ```
6.  Copy this MAC Address.

### Step 2: Power On & Connect
1.  Turn on the ESP32.
    -   It will try to connect via Ethernet (LAN).
    -   If that fails, it tries WiFi.
    -   If WiFi fails, it creates a Hotspot named `SmartBilliardAP` (Password: `password`). Connect to it to configure WiFi.

### Step 3: Register Device
1.  Go to the Admin Panel → **Devices**.
2.  Click **Create New**.
3.  Enter the **MAC Address** you copied earlier.
4.  Fill in the device name and location.

### Step 4: Map Channels
1.  Go to **Device Channels**.
2.  Assign GPIO pins (e.g., 25, 26, 27) to specific **Tables**.

### Step 5: Start Booking
1.  Go to **Bookings**.
2.  Create a booking for a Table.
3.  The ESP32 will automatically turn ON the light for that table.
4.  When time is up, it will turn OFF.

## Troubleshooting
-   **Device Offline?**: Check if your computer's Firewall is blocking port 8000.
-   **Commands not received?**: Ensure the `device_id` in the database matches the one the ESP32 received during config fetch.
