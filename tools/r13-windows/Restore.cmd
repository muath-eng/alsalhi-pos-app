@echo off
"%~dp0shell\pwsh.exe" -NoProfile -File "%~dp0StoreTools.ps1" -Action Restore
pause
