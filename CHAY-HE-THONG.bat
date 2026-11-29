@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0"
echo SAI GON CMC - KHOI DONG HE THONG
echo Lan dau can Docker Desktop va Internet. Hay giu cua so nay cho den khi web mo.
echo.
if not exist "compose.demo.yaml" goto missing
if not exist "scripts\start-demo.ps1" goto missing
if /I "%~1"=="stop" goto stop
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\start-demo.ps1"
if errorlevel 1 goto failed
exit /b 0
:stop
docker compose -p cmc-demo -f "%~dp0compose.demo.yaml" down --remove-orphans
if errorlevel 1 goto failed
exit /b 0
:missing
echo Hay giai nen TOAN BO thu muc ung dung truoc khi chay. Khong tach rieng file BAT.
goto failed
:failed
echo.
echo Khong hoan tat. Hay xem thong bao loi phia tren.
pause
exit /b 1
