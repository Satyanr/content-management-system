# Production readiness report

## Decision

**NO-GO for public production.** The baseline authorization findings have local regression coverage. Public HTTPS and remote Windows acceptance, deployment-target SMTP, and capacity testing with concurrent traffic remain open. Windows Player 2.0.5 is available as an unsigned portable test candidate. NSIS failed to open its final output file on this host, including a retry outside OneDrive. The intermediate setup executable was excluded from the candidate.

Baseline revision: `136fefb1b2f5c3e37910735465c41518d9f05584`, clean before changes. The remediation is in the local working tree. Review `git status --short` and `git diff` with the [audit findings](production-hardening-audit.md) before committing.

## Changes and compatibility

| Area | Principal files and behavior |
| --- | --- |
| Authorization | `app/Policies/{User,Role,Permission}Policy.php`, corresponding services and Livewire tables. Service-level scope and delegation checks protect privileged and same-company targets, system roles and application permissions. Global settings and navigation writes are restricted. |
| Auth and Livewire | `app/Models/User.php`, `routes/auth.php`, `routes/web.php`, `app/Services/CmsMfa.php`, `AppServiceProvider`, auth/profile views and session configuration. Effective verification, TOTP, recovery, password confirmation, private reset session context, live middleware and workspace binding. |
| Media and device | `PrivateMediaPath`, `MediaFormats`, `MediaIntegrity`, `DeviceMediaFile`, `DeviceManifestService`, `ScheduleResolver`, admin media controllers and Player API controller. File checksums and selective cache reduce repeated reads while preserving authorization and byte verification for delivery. |
| Deployment and verification | Production template, examples and packaging script in `deployment/`, CI and Dependabot files in `.github/`, test cases in `tests/Feature/` and `tests/Load/`, and this documentation. |
| Windows | `players/windows/package.json` and lockfile target Electron 45.7.0. API version, manifest schema, player application ID and cache/journal formats are unchanged. |

Additive migrations create encrypted MFA storage fields on `users` and checksum metadata on `media_assets`. Neither migration marks existing accounts as verified or recalculates hashes during schema deployment. Use `cms:media-checksums` for existing media. The original v1 and v2 endpoints, Player 2.0.4 wire formats, Range requests, pairing lifecycle, offline playback and delayed Proof of Play remain in place. Locked user administration and newly enforced email verification are intentional changes in access behavior.

## Executed local verification

| Check | Status | Evidence |
| --- | --- | --- |
| Baseline Laravel/CMS JS/Player suites | PASS | 227 PHP, 54 CMS JS, 45 Player unit tests. |
| Final Laravel suite | PASS | 241 tests, 1,483 assertions. |
| Authorization and tenant regressions | PASS | Same-company super-admin protection, cross-company writes, prohibited roles, last verified super-admin and same-company device-cache isolation. |
| Livewire persistence | PASS | Real update route rejected revoked permission, inactive company and stale workspace. The UserTable server-owned edit target is locked. |
| HTTP media and player API | PASS | Suite covers authorized Range, 304 after authorization, unauthorized and revoked devices, private storage and altered-file denial. |
| Auth and MFA | PASS | Local verification/resend/expiry, password reset, enrollment, required-factor checks and replay-resistant recovery. SMTP service delivery is BLOCKED on target configuration. |
| Composer | PASS | Strict validation, locked audit (zero advisories), and PHP 8.4 platform check. |
| CMS release archive | PASS for contents | Production Vite assets bundled, allowlisted inventory and every file checked against its source, SHA-256 sidecar generated. |
| Extracted production smoke test | PASS | PHP 8.4 and isolated SQLite. Production-only Composer dependencies, migrations, seeders, Laravel caches, admin provisioning, built assets, secure cookies, HSTS, exact host and proxy headers, and direct storage denial were checked in the application kernel. |
| npm CMS | PASS | Isolated clean install, full and runtime audit (zero advisories), 54 JS tests and production build. |
| npm Windows | PARTIAL | Clean install and 45 unit tests pass; runtime-only audit reports zero npm advisories. Full audit fails on 11 moderate build-tool entries. |
| Electron 45.7.0 on Windows | PASS | Verified Electron archive SHA-256 against the locked package. Four E2E tests passed after selecting windows at navigation commit. |
| NSIS installer / Authenticode | FAIL / BLOCKED | Local NSIS final write failed. Portable ZIP contains the verified unpacked player; its executable reports NotSigned. A release signing identity is required for a signed installer. |
| Code and history secret scan | PARTIAL | Signature-only scan across tracked files and all 43 available commits produced zero matching locations. Download of checksum-pinned Gitleaks was blocked; the CI job retains full redacted verification. |
| GitHub CI | NOT TESTED | Pinned workflow and Dependabot configuration are local. GitHub settings and workflow runs require a maintainer's normal repository workflow. |
| Public HTTPS / MySQL / remote Windows | BLOCKED | Target credentials, domain, reverse proxy and separate physical tester are not available in this session. |

Windows build-tool audit reports moderate advisories in `glob` and `minimatch` through Electron's architecture and packaging helpers. They affect installer build inputs and pattern handling, outside packaged npm runtime dependencies. Build from a trusted checkout with a controlled build path. npm's proposed automatic fix would downgrade electron-builder to 25.1.0; CI keeps this finding visible. Electron separately publishes runtime fixes and upstream backports. [Electron advisories](https://github.com/electron/electron/security/advisories) [Electron 45.7.0 release](https://releases.electronjs.org/release/v45.7.0)

Keep registration disabled for production. If the legacy form is explicitly enabled, its duplicate-email validation remains observable. The reset request returns the same response for known and unknown accounts.

### Isolated device sweep

Sequential requests in one PHP process, authenticated v2 manifest GET plus media HEAD per device, SQLite in memory, ten playlist items and synthetic bytes. CPU is process CPU time. Memory is PHP peak across the sweep.

| Devices | Requests | RPS | Avg ms | P95 ms | Errors | Queries | CPU s | Peak MiB |
| ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| 10 | 20 | 114.72 | 8.71 | 8.15 | 0 | 290 | 0.172 | 44 |
| 25 | 50 | 143.14 | 6.98 | 8.04 | 0 | 705 | 0.359 | 44 |
| 50 | 100 | 139.08 | 7.18 | 9.19 | 0 | 1400 | 0.703 | 44 |
| 100 | 200 | 146.60 | 6.82 | 7.86 | 0 | 2800 | 1.359 | 44 |

Production load remains PARTIAL. Measure network concurrency, MySQL/PHP-FPM saturation, actual media throughput and physical disk I/O on an isolated infrastructure replica. [Reproduction and security testing](security-testing.md)

## Acceptance and rollback

Apply endpoint-specific proxy and upload limits, valid HTTPS, exact host validation, SMTP, a least-privilege MySQL user, private storage and verified backups. Establish two verified privileged administrators with MFA before opening access. Record artifact hashes and signer status, capture remote device activation, offline playback and Proof of Play reconciliation, and record the results with sensitive data removed. [Deployment](production-deployment.md) [Remote acceptance](remote-demo-deployment.md#remote-device-acceptance-checklist)

On failure, restrict ingress and queue workers, preserve diagnostic evidence and restore the previous compatible deployment or a verified coordinated DB/media backup. Repeat authentication, device revocation, media access and health checks before restoring service. [Backup and rollback](backup-restore.md)
