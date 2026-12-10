# CMS Signage Player — Windows Player v2

Electron app for Windows 10/11 x64. Dependencies and builds are isolated from Laravel/Vite.

```powershell
cd D:\Program\content-management-system\players\windows
npm.cmd ci
npm.cmd start
```

Enter your **HTTPS CMS origin** and the 10-minute activation code generated from Devices in the selected company workspace. Credential stays encrypted in Windows userData and never enters the renderer.

For local development only:

```powershell
# Run the CMS separately with php artisan serve --host=127.0.0.1 --port=8000
npm.cmd start -- --allow-localhost-http
```

Enter `http://127.0.0.1:8000`. The packaged application rejects HTTP even with this flag. Production requires valid HTTPS; no certificate verification bypass is implemented.

By default the playlist opens fullscreen on an extended display, or on the primary display when only one display is connected. To choose a display, open **Player settings** from the Windows notification area or press **Ctrl+Alt+O** in the Player. Settings open in a separate window, on the primary monitor when the playlist is on an extended display. Under **Playlist display**, select **Automatic**, **Primary display**, or a specific monitor, then save. If a saved monitor is disconnected, playback moves to the primary display and returns when that monitor reconnects.

**Fill screen** scales the playlist to the display edges. A different playlist aspect ratio can crop the edges. Select **Show entire playlist** to keep every part visible, with black bars where needed. Player settings also controls kiosk, auto-start, audio and the optional 6–12 digit PIN.

PIN unlock lasts five minutes. Five failed attempts block access for one minute. When a PIN is set, restart, re-pair and manual sync require an unlock.

```powershell
npm.cmd test          # unit + integration/mock API
npm.cmd run test:e2e  # Electron setup and visible fullscreen playback on Windows
npm.cmd run pack      # unpacked executable
npm.cmd run dist      # NSIS x64 installer, no publishing
```

Installer: `dist/CMS-Signage-Player-2.0.3-x64-Setup.exe`. Build is unsigned unless your own valid signing certificate is configured. Installer/uninstaller, Start Menu entry and optional desktop shortcut settings are configured via electron-builder. Desktop shortcut is off by default. User data remains across upgrades and uninstall.

During a content update, the Player keeps showing the active playlist while it downloads, verifies and confirms the full replacement package. A content-timed page plays each visible Window's sequence once and advances after all Windows finish. Video items in Auto mode use the duration of the verified local video.

CMS requests in Electron use a dedicated Chromium network session. If a media connection drops, the Player keeps the partial file and resumes the transfer on its next sync when the revision and checksum still match.

Version 2.0.0 requests Player API v2 for always-on primary Playlists, persistent/temporary schedule switching, per-item play limits, durable counters and Proof of Play uploads. Old v1 cached manifests remain supported; v1 API semantics stay unchanged. Update CMS and Player together. Media zoom/pan/fit uses the same shared Studio renderer. See [always-on and Proof of Play guide](../../docs/always-on-playlist-proof-of-play.md) and [UI transform guide](../../docs/ui-simplification-beginner-guide.md).

`prepare:shared` copies the existing Studio playback modules and manifest schema without changing CMS sources. Run scripts from this repository so those sources are available; generated copies are included in the packaged app. Lockfile is committed as source; node_modules/dist/test-results are ignored.

Full architecture, test results, storage paths, offline/revocation policy, clean uninstall, manual acceptance checks and Android preparation: [docs/windows-player-step8.md](../../docs/windows-player-step8.md).

Real Laravel + Electron acceptance (creates and cleans tagged temporary local fixtures; local MySQL must be available):

```powershell
$env:CMS_REAL_ACCEPTANCE = '1'
npx.cmd playwright test tests/e2e/always-on-localhost.spec.js
```

Playback counters and unsent events live in userData/playback/playback.journal, outside media cache GC. Do not manually delete this journal to clean media cache. It contains no device credential. A reset through CMS uses a new counter epoch and preserves history.
