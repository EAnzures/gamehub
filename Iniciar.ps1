$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
$php = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $php -and (Test-Path -LiteralPath 'C:\xampp\php\php.exe')) { $php = 'C:\xampp\php\php.exe' }
if (-not $php) { throw 'No se encontró PHP. Instala PHP 8.2+ con pdo_sqlite, curl y mbstring.' }
& $php (Join-Path $PSScriptRoot 'herramientas\instalar.php')
if ($LASTEXITCODE -ne 0) { throw 'No se pudo preparar el proyecto.' }
New-Item -ItemType Directory -Path (Join-Path $PSScriptRoot 'logs') -Force | Out-Null
$servicios = [ordered]@{jugadores=8001; equipos=8002; torneos=8003; inscripciones=8004}
$procesos = @()
$anterior = $env:GAMEHUB_SERVICIO
try {
    foreach ($puerto in $servicios.Values) {
        $comprobacion = [System.Net.Sockets.TcpListener]::new([System.Net.IPAddress]::Loopback, $puerto)
        try { $comprobacion.Start() } finally { $comprobacion.Stop() }
    }
    foreach ($nombre in $servicios.Keys) {
        $env:GAMEHUB_SERVICIO = $nombre
        $argumentos = @('-S', "127.0.0.1:$($servicios[$nombre])", '-t', ('"' + $PSScriptRoot + '"'), ('"' + (Join-Path $PSScriptRoot 'herramientas\router.php') + '"'))
        $procesos += Start-Process -FilePath $php -ArgumentList $argumentos -WorkingDirectory $PSScriptRoot -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $PSScriptRoot "logs\$nombre.out.log") -RedirectStandardError (Join-Path $PSScriptRoot "logs\$nombre.log")
    }
    foreach ($nombre in $servicios.Keys) {
        $listo = $false
        for ($intento=0; $intento -lt 30; $intento++) {
            try {
                $r = Invoke-RestMethod -Uri "http://127.0.0.1:$($servicios[$nombre])/$nombre/salud.php" -TimeoutSec 1
                if ($r.estado -eq 'ok') { $listo=$true; break }
            } catch { Start-Sleep -Milliseconds 200 }
        }
        if (-not $listo) { throw "No inició $nombre. Revisa logs\$nombre.log" }
    }
    Write-Host 'GameHub listo: http://127.0.0.1:8003'
    Write-Host 'Acceso: claveAdmin de configuracion.php. Ctrl+C detiene los cuatro servicios.'
    while ($true) {
        foreach ($proceso in $procesos) { if ($proceso.HasExited) { throw 'Un servicio se detuvo. Revisa logs/.' } }
        Start-Sleep -Milliseconds 500
    }
} finally {
    foreach ($proceso in $procesos) { if (-not $proceso.HasExited) { Stop-Process -Id $proceso.Id -Force -ErrorAction SilentlyContinue } }
    $env:GAMEHUB_SERVICIO = $anterior
}
