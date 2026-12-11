# Kofiboss Android app

The APK is an Android WebView client for the Kofiboss Laravel server. It requires the server and a network connection to complete sales and use the application.

The default server address is `http://192.168.1.5/Kofiboss/public/`. On the phone, use the PC's Wi-Fi IPv4 address rather than `localhost` or `127.0.0.1`; those addresses point back to the phone. The phone and PC must be on the same trusted Wi-Fi, and XAMPP Apache must be running. Use `.\start-lan.ps1` from the project directory to display the current LAN address.

Use the **Server** button in the app to change the PC's address. If the page does not load, verify the Wi-Fi network and allow Apache through Windows Firewall. The app preserves the configured server address between launches.

## Build

Install JDK 17 or newer and Android SDK Platform 35. From this directory, run:

```powershell
.\gradlew.bat assembleDebug
```

The APK is created at `app\build\outputs\apk\debug\app-debug.apk`. APKs are debug-signed for private testing and are not Play Store releases.
