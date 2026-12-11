$ErrorActionPreference = 'Stop'

$identity = [Security.Principal.WindowsIdentity]::GetCurrent()
$principal = New-Object Security.Principal.WindowsPrincipal($identity)
if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    throw 'Run this script from an elevated PowerShell window (Run as Administrator).'
}

$ruleName = 'Kofiboss LAN TCP 8010'
$existingRule = Get-NetFirewallRule -DisplayName $ruleName -ErrorAction SilentlyContinue
if ($null -ne $existingRule) {
    Write-Host 'The Kofiboss LAN firewall rule already exists.'
    return
}

New-NetFirewallRule `
    -DisplayName $ruleName `
    -Description 'Allow Kofiboss demo access from devices on the connected local subnet only.' `
    -Direction Inbound `
    -Action Allow `
    -Protocol TCP `
    -LocalPort 8010 `
    -RemoteAddress LocalSubnet `
    -Profile Domain, Private, Public | Out-Null

Write-Host 'Allowed inbound TCP 8010 from the local subnet only.' -ForegroundColor Green
