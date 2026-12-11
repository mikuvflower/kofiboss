# Kofiboss POS

A Laravel point-of-sale and inventory management system for a single beverage shop. The web app and Android WebView app require the Laravel server to be reachable to sign in and complete transactions. The installable desktop web app is online-only; it does not provide offline sales or synchronization.

## Requirements

- PHP 8.2 or newer with the extensions required by Laravel
- Composer
- Node.js and npm
- SQLite for local development, or MySQL for a configured deployment

## Local setup

1. Install dependencies and build the frontend:

   ```powershell
   composer install
   npm install
   npm run build
   ```

2. Copy `.env.example` to `.env` if needed. Configure `APP_URL` and your database connection. For local SQLite development, set `DB_CONNECTION=sqlite` and create `database/database.sqlite`.
3. Generate the application key, apply migrations, and seed the sample catalog:

   ```powershell
   php artisan key:generate
   php artisan migrate --seed
   ```

   `migrate` preserves existing data. Do not use `migrate:fresh` on a database you need to keep.

4. Start Laravel:

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

   Open `http://127.0.0.1:8000`.

## Sample accounts

The database seeder creates:

- Owner: `owner@kofiboss.local`
- Staff: `staff@kofiboss.local`
- Password for both: `password`

These are development-only credentials. Change or remove them before any production deployment.

## Android app on the local network (Windows)

Start Apache in the XAMPP Control Panel. Run `powershell -NoProfile -ExecutionPolicy Bypass -File .\start-lan.ps1` from this project directory to display the PC's current Wi-Fi address and Kofiboss URL. In the Android app, enter that PC address; do not use `localhost` or `127.0.0.1`, which refer to the phone itself. Keep both devices on a trusted network and ensure Windows Firewall permits the connection.

The Android app is an online WebView client. The Laravel server must be running and reachable for login and transactions. To build a debug APK, install JDK 17+ and Android SDK Platform 35, then run from `android-app`:

```powershell
.\gradlew.bat assembleDebug
```

The output is `android-app\app\build\outputs\apk\debug\app-debug.apk`. Debug APKs are for private testing, not Play Store distribution.

## Desktop installation

In Chrome or Edge, use the browser's Install option. Installation requires HTTPS or localhost. The installed app still needs the Laravel server and an active connection to it.

## Voids and permissions

Staff can submit void requests for their completed transactions. Owners and manager accounts can approve or reject requests. Approving marks the order voided and restores its recorded ingredient usage. Managers can review voids but cannot access owner-only inventory, reports, or account administration. Owners assign manager access from Team Accounts.

## Deployment and backups

Configure production environment values and a secured MySQL database, set `APP_DEBUG=false`, use HTTPS, and do not deploy the sample credentials. Apply database changes with `php artisan migrate --force` and build assets with `npm run build`.

Back up SQLite only while the application is stopped. For MySQL, use the database provider's backup or dump tooling.
"# Kofiboss" 
