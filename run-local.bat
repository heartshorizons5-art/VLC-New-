@echo off
setlocal
cd /d "%~dp0"
for %%I in ("%~dp0.") do set "SITEFOLDER=%%~nxI"
set "SITEURL=http://localhost/%SITEFOLDER%"
title Virtual Learning College - XAMPP Local Setup
cls
echo ======================================================
echo   VIRTUAL LEARNING COLLEGE - DYNAMIC LOCAL WEBSITE
echo ======================================================
echo.
echo This backend requires Apache/PHP and MySQL.
echo Recommended: XAMPP.
echo.
if exist "C:\xampp\xampp-control.exe" (
  echo Opening XAMPP Control Panel...
  start "" "C:\xampp\xampp-control.exe"
) else (
  echo XAMPP Control Panel was not found at C:\xampp.
  echo Open your Apache/MySQL control panel manually.
)
echo.
echo 1. Start Apache and MySQL.
echo 2. Make sure this folder is inside XAMPP htdocs.
echo 3. Your local URL is expected to be:
echo    %SITEURL%/
echo.
echo Installer:
echo    %SITEURL%/install/
echo.
echo Admin login:
echo    %SITEURL%/admin/
echo.
pause
start "" "%SITEURL%/install/"
endlocal
