@echo off
echo ========================================
echo Real Estate Database Setup
echo ========================================
echo.
echo This script will help you set up the database.
echo.
echo Please make sure:
echo 1. XAMPP is running (Apache and MySQL)
echo 2. You have access to phpMyAdmin
echo.
echo Press any key to open phpMyAdmin...
pause >nul

start http://localhost/phpmyadmin

echo.
echo ========================================
echo Setup Instructions:
echo ========================================
echo 1. In phpMyAdmin, click "New" on the left sidebar
echo 2. Enter "real_estate" as the database name
echo 3. Click "Create"
echo 4. Select the "real_estate" database
echo 5. Click the "SQL" tab
echo 6. Copy the contents of schema.sql and paste it
echo 7. Click "Go" to execute
echo.
echo Default login credentials after setup:
echo - Admin: admin@realestate.com / password
echo - Agent: john@realestate.com / password
echo - Buyer: mike@example.com / password
echo.
echo Press any key to exit...
pause >nul
