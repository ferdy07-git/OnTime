@echo off
chcp 65001 >nul
cd /d "%~dp0"

echo ==========================================
echo   AGGIORNAMENTO RAPIDO DA GITHUB (PULL)
echo ==========================================
echo.

git pull --rebase
if %errorlevel% neq 0 (
    echo.
    echo Errore durante il pull. Controlla eventuali modifiche locali o conflitti.
    pause
    exit /b %errorlevel%
)

echo.
echo Aggiornamento completato!
pause
