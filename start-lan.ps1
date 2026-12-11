$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

$route = Get-NetRoute -AddressFamily IPv4 -DestinationPrefix '0.0.0.0/0' |
    Sort-Object RouteMetric |
    Select-Object -First 1

if ($null -eq $route) {
    throw 'No active IPv4 network route was found. Connect the PC to Wi-Fi and try again.'
}

$address = Get-NetIPAddress -InterfaceIndex $route.InterfaceIndex -AddressFamily IPv4 -AddressState Preferred |
    Where-Object { $_.IPAddress -notlike '169.254.*' } |
    Select-Object -First 1

if ($null -eq $address) {
    throw 'No usable Wi-Fi IPv4 address was found.'
}

$apacheUrl = "http://$($address.IPAddress)/Kofiboss/public/"
$apacheListeners = @(Get-NetTCPConnection -State Listen -LocalPort 80 -ErrorAction SilentlyContinue)
if ($apacheListeners.Count -gt 0) {
    $status = curl.exe -sS -o NUL -w '%{http_code}' --max-time 5 $apacheUrl
    if ($LASTEXITCODE -eq 0 -and [int]$status -ge 200 -and [int]$status -lt 400) {
        Write-Host "Kofiboss LAN address: $apacheUrl" -ForegroundColor Green
        Write-Host 'Keep XAMPP Apache running; connect the phone to this same Wi-Fi.'
        return
    }

    throw "Apache is listening, but Kofiboss did not respond at $apacheUrl (HTTP $status)."
}

$port = 8010
$serverUrl = "http://$($address.IPAddress):$port/"
Write-Host "Kofiboss fallback address: $serverUrl" -ForegroundColor Yellow
Write-Warning 'XAMPP Apache is not running. The fallback needs an inbound TCP 8010 firewall rule.'

$rule = Get-NetFirewallRule -DisplayName 'Kofiboss LAN TCP 8010' -ErrorAction SilentlyContinue
if ($null -eq $rule) {
    Write-Warning 'If the phone cannot connect, run allow-lan-firewall.ps1 in PowerShell as Administrator.'
}

$listeners = @(Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue)
if ($listeners.Count -gt 0) {
    if ($listeners | Where-Object { $_.LocalAddress -eq '0.0.0.0' -or $_.LocalAddress -eq $address.IPAddress }) {
        Write-Host "Kofiboss is already listening on port $port."
        return
    }

    throw "Port $port is already listening on loopback only. Stop that server and run this script again."
}

if ($null -eq (Get-Command php -ErrorAction SilentlyContinue)) {
    throw 'PHP was not found on PATH. Add the XAMPP PHP folder to PATH or run php artisan serve --host=0.0.0.0 --port=8010 manually.'
}

php artisan serve --host=0.0.0.0 --port=$port
