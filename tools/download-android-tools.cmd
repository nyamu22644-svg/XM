@echo off
set "TARGET=C:\Users\ThinkPad\XM\orfinex-broker-design\.android-downloads\commandlinetools-win-11076708_latest.zip"
if not exist "C:\Users\ThinkPad\XM\orfinex-broker-design\.android-downloads" mkdir "C:\Users\ThinkPad\XM\orfinex-broker-design\.android-downloads"
:retry
curl.exe -f -L --continue-at - --retry 100 --retry-all-errors --retry-delay 1 --output "%TARGET%" "https://dl.google.com/android/repository/commandlinetools-win-11076708_latest.zip"
if errorlevel 1 goto retry
