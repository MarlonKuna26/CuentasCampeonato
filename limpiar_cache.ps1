# Script para limpiar caché y reiniciar XAMPP
# Ejecutar como administrador para mejores resultados

Write-Host "🔄 LIMPIEZA DE CACHÉ - SISTEMA CAMPEONATO" -ForegroundColor Cyan
Write-Host "=========================================" -ForegroundColor Cyan

# Función para limpiar caché de Chrome
function Clear-ChromeCache {
    Write-Host "🌐 Limpiando caché de Chrome..." -ForegroundColor Yellow
    
    $chromePaths = @(
        "$env:LOCALAPPDATA\Google\Chrome\User Data\Default\Cache\*",
        "$env:LOCALAPPDATA\Google\Chrome\User Data\Default\Code Cache\*"
    )
    
    foreach ($path in $chromePaths) {
        if (Test-Path $path) {
            try {
                Remove-Item $path -Recurse -Force -ErrorAction SilentlyContinue
                Write-Host "  ✅ Limpiado: $path" -ForegroundColor Green
            } catch {
                Write-Host "  ⚠️  No se pudo limpiar: $path" -ForegroundColor Orange
            }
        }
    }
}

# Función para limpiar caché de Firefox
function Clear-FirefoxCache {
    Write-Host "🦊 Limpiando caché de Firefox..." -ForegroundColor Yellow
    
    $firefoxProfile = "$env:APPDATA\Mozilla\Firefox\Profiles"
    if (Test-Path $firefoxProfile) {
        Get-ChildItem $firefoxProfile -Directory | ForEach-Object {
            $cachePath = Join-Path $_.FullName "cache2"
            if (Test-Path $cachePath) {
                try {
                    Remove-Item "$cachePath\*" -Recurse -Force -ErrorAction SilentlyContinue
                    Write-Host "  ✅ Limpiado caché de Firefox" -ForegroundColor Green
                } catch {
                    Write-Host "  ⚠️  No se pudo limpiar Firefox" -ForegroundColor Orange
                }
            }
        }
    }
}

# Función para reiniciar servicios XAMPP
function Restart-XAMPPServices {
    Write-Host "🔄 Reiniciando servicios XAMPP..." -ForegroundColor Yellow
    
    # Detener Apache
    try {
        Stop-Process -Name "httpd" -Force -ErrorAction SilentlyContinue
        Write-Host "  ✅ Apache detenido" -ForegroundColor Green
    } catch {
        Write-Host "  ℹ️  Apache no estaba corriendo" -ForegroundColor Blue
    }
    
    # Reiniciar Apache
    Start-Sleep -Seconds 2
    
    $xamppPath = "C:\xampp\apache\bin\httpd.exe"
    if (Test-Path $xamppPath) {
        try {
            Start-Process $xamppPath -WindowStyle Hidden
            Write-Host "  ✅ Apache reiniciado" -ForegroundColor Green
        } catch {
            Write-Host "  ❌ No se pudo reiniciar Apache" -ForegroundColor Red
        }
    }
}

# Función principal
function Main {
    Write-Host ""
    Write-Host "Selecciona una opción:" -ForegroundColor White
    Write-Host "1. Limpiar caché de navegadores" -ForegroundColor Gray
    Write-Host "2. Reiniciar XAMPP" -ForegroundColor Gray
    Write-Host "3. Ambos (Recomendado)" -ForegroundColor Green
    Write-Host "4. Solo mostrar URLs del proyecto" -ForegroundColor Gray
    Write-Host ""
    
    $opcion = Read-Host "Opción (1-4)"
    
    switch ($opcion) {
        "1" {
            Clear-ChromeCache
            Clear-FirefoxCache
            Write-Host "✅ Caché de navegadores limpiado" -ForegroundColor Green
        }
        "2" {
            Restart-XAMPPServices
            Write-Host "✅ XAMPP reiniciado" -ForegroundColor Green
        }
        "3" {
            Clear-ChromeCache
            Clear-FirefoxCache
            Restart-XAMPPServices
            Write-Host "✅ Todo limpiado y reiniciado" -ForegroundColor Green
        }
        "4" {
            # Solo mostrar URLs
        }
        default {
            Write-Host "❌ Opción inválida" -ForegroundColor Red
            return
        }
    }
    
    Write-Host ""
    Write-Host "🔗 URLs del proyecto:" -ForegroundColor Cyan
    Write-Host "  Dashboard:     http://localhost/CuentasCampeonato/" -ForegroundColor White
    Write-Host "  Movimientos:   http://localhost/CuentasCampeonato/movimientos.php" -ForegroundColor White
    Write-Host "  Limpiar Cache: http://localhost/CuentasCampeonato/limpiar_cache.html" -ForegroundColor White
    Write-Host "  Probar Campo:  http://localhost/CuentasCampeonato/test_input_monto.html" -ForegroundColor White
    Write-Host ""
    
    $abrir = Read-Host "¿Abrir el navegador con el proyecto? (s/n)"
    if ($abrir -eq "s" -or $abrir -eq "S") {
        Start-Process "http://localhost/CuentasCampeonato/"
        Write-Host "🌐 Navegador abierto" -ForegroundColor Green
    }
}

# Ejecutar
try {
    Main
} catch {
    Write-Host "❌ Error: $($_.Exception.Message)" -ForegroundColor Red
}

Write-Host ""
Write-Host "Presiona cualquier tecla para salir..." -ForegroundColor Gray
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")