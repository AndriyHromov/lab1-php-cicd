@echo off
cd /d "%~dp0"
set PHP="C:\Users\Kozak Shvayka\AppData\Local\Temp\opencode\php82\php.exe"

echo Starting Laravel on http://127.0.0.1:8000 ...
start "Laravel serve" %PHP% artisan serve --host=127.0.0.1 --port=8000
start "Laravel queue" %PHP% artisan queue:work --tries=1 --timeout=0

echo.
echo URLs:
echo   http://127.0.0.1:8000/
echo   http://127.0.0.1:8000/ui/invoices
echo   http://127.0.0.1:8000/api/documentation
echo   http://127.0.0.1:8000/api/v1/invoices
echo.
echo Demo login: demo@example.com / password123
