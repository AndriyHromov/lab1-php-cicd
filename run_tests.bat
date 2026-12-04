@echo off
cd /d "%~dp0"
set PHP="C:\Users\Kozak Shvayka\AppData\Local\Temp\opencode\php82\php.exe"

echo ===== PHPUnit =====
%PHP% artisan test
if errorlevel 1 goto :fail

echo ===== Pint =====
%PHP% vendor\bin\pint --test
if errorlevel 1 goto :fail

echo ===== ALL GREEN =====
exit /b 0

:fail
echo ===== FAILED =====
exit /b 1
