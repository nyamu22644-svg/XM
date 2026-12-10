@echo off
set "TARGET=C:\Users\ThinkPad\.gradle\wrapper\dists\gradle-8.11.1-bin\bpt9gzteqjrbo1mjrsomdt32c\gradle-8.11.1-bin.zip.part"
:retry
curl.exe -f -L --continue-at - --retry 100 --retry-all-errors --retry-delay 1 --output "%TARGET%" "https://services.gradle.org/distributions/gradle-8.11.1-bin.zip"
if errorlevel 1 goto retry
