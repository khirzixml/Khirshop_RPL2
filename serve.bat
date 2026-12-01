@echo off
title KhirShop - Local Server Runner
echo ========================================================
echo        KHIRSHOP - SMART MOBILE STORE & POS SYSTEM
echo          Tugas Mata Kuliah Rekayasa Perangkat Lunak 2
echo ========================================================
echo.

set PHP_EXE=C:\xampp\php\php.exe

if exist "%PHP_EXE%" (
    echo Menggunakan PHP dari XAMPP: %PHP_EXE%
) else (
    set PHP_EXE=php
    echo Mencari PHP dari sistem PATH...
)

echo.
echo Server berjalan di: http://localhost:8000
echo Tekan Ctrl+C untuk menghentikan server.
echo.

"%PHP_EXE%" -S localhost:8000
pause
