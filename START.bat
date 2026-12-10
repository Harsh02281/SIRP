@echo off
setlocal EnableExtensions EnableDelayedExpansion
title Student Grievance Resolution Portal (SIRP) - Launcher

echo ============================================================
echo   Student Grievance Resolution Portal (SIRP) - Launcher
echo ============================================================
echo.

set "PROJECT_DIR=%~dp0"
if "%PROJECT_DIR:~-1%"=="\" set "PROJECT_DIR=%PROJECT_DIR:~0,-1%"

REM 1. Detect XAMPP installation directory
set "XAMPP_DIR="
for %%D in ("C:\xampp" "D:\xampp" "E:\xampp") do (
    if exist "%%~D\apache\bin\httpd.exe" if exist "%%~D\mysql\bin\mysqld.exe" (
        set "XAMPP_DIR=%%~D"
        goto :xampp_found
    )
)

echo [ERROR] XAMPP installation was not found in C:\xampp, D:\xampp, or E:\xampp.
echo Please install XAMPP (with Apache and MySQL) and try again.
echo.
pause
exit /b 1

:xampp_found
echo [OK] Found XAMPP at: %XAMPP_DIR%

REM 2. Link project folder into htdocs\SIRP if not already linked
if not exist "%XAMPP_DIR%\htdocs\SIRP" (
    echo [INFO] Linking "%PROJECT_DIR%" to "%XAMPP_DIR%\htdocs\SIRP"...
    mklink /J "%XAMPP_DIR%\htdocs\SIRP" "%PROJECT_DIR%" >nul 2>&1
    if errorlevel 1 (
        echo [ERROR] Failed to link project folder to %XAMPP_DIR%\htdocs\SIRP.
        pause
        exit /b 1
    )
)

REM 3. Start Apache if not already running
tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I "httpd.exe" >NUL
if errorlevel 1 (
    echo [INFO] Starting Apache server...
    start "" /B "%XAMPP_DIR%\apache\bin\httpd.exe"
) else (
    echo [OK] Apache is already running.
)

REM 4. Start MySQL if not already running
tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I "mysqld.exe" >NUL
if errorlevel 1 (
    echo [INFO] Starting MySQL server...
    start "" /B "%XAMPP_DIR%\mysql\bin\mysqld.exe" --defaults-file="%XAMPP_DIR%\mysql\bin\my.ini" --standalone
) else (
    echo [OK] MySQL is already running.
)

REM 5. Wait for MySQL to be ready (up to 30 seconds)
echo [INFO] Waiting for MySQL to become ready...
set /a RETRIES=0
:wait_mysql
"%XAMPP_DIR%\mysql\bin\mysqladmin.exe" -u root ping --silent >nul 2>&1
if not errorlevel 1 goto :mysql_ready
set /a RETRIES+=1
if %RETRIES% GEQ 30 (
    echo [ERROR] MySQL did not become ready in time. Please check XAMPP MySQL logs.
    pause
    exit /b 1
)
timeout /t 1 /nobreak >nul
goto :wait_mysql

:mysql_ready
echo [OK] MySQL is ready.

REM 6. Wait for Apache port 80 to be listening (up to 20 seconds)
echo [INFO] Waiting for Apache to become ready...
set /a ARETRIES=0
:wait_apache
powershell -NoProfile -Command "try { $c = New-Object Net.Sockets.TcpClient('127.0.0.1', 80); $c.Close(); exit 0 } catch { exit 1 }" >nul 2>&1
if not errorlevel 1 goto :apache_ready
set /a ARETRIES+=1
if %ARETRIES% GEQ 20 (
    echo [ERROR] Apache did not start on port 80. Another application may be using port 80.
    pause
    exit /b 1
)
timeout /t 1 /nobreak >nul
goto :wait_apache

:apache_ready
echo [OK] Apache is ready.

REM 7. Check if sirp_database exists; initialize if missing
"%XAMPP_DIR%\mysql\bin\mysql.exe" -u root -e "USE sirp_database;" >nul 2>&1
if errorlevel 1 (
    echo [INFO] Initializing sirp_database from database\sirp_database.sql...
    "%XAMPP_DIR%\mysql\bin\mysql.exe" -u root < "%PROJECT_DIR%\database\sirp_database.sql"
    if errorlevel 1 (
        echo [ERROR] Failed to initialize sirp_database.
        pause
        exit /b 1
    )
    echo [OK] Database initialized successfully.
) else (
    echo [OK] Database sirp_database already exists.
)

REM 8. Open Google Chrome (or default browser) to http://localhost/SIRP/
echo [INFO] Opening http://localhost/SIRP/ ...
set "CHROME_EXE="
if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" set "CHROME_EXE=%ProgramFiles%\Google\Chrome\Application\chrome.exe"
if exist "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" set "CHROME_EXE=%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"
if exist "%LocalAppData%\Google\Chrome\Application\chrome.exe" set "CHROME_EXE=%LocalAppData%\Google\Chrome\Application\chrome.exe"

if defined CHROME_EXE (
    start "" "%CHROME_EXE%" "http://localhost/SIRP/"
) else (
    start "" "http://localhost/SIRP/"
)

echo.
echo [SUCCESS] SIRP is running at http://localhost/SIRP/
timeout /t 3 /nobreak >nul
exit /b 0
