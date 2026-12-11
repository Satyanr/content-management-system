# Production hardening audit

Baseline: 136fefb1b2f5c3e37910735465c41518d9f05584. The working tree was clean at inspection. Baseline suites passed: 227 PHP tests and 1,386 assertions with SQLite in memory, 54 CMS JavaScript tests, and 45 Windows Player unit tests.

| Finding at baseline | Severity | Status |
| --- | --- | --- |
| User administration checked company ownership but could change a same-company privileged account. Services lacked actor and delegation checks. | Critical | PASS |
| Global role and permission writes were reachable through management permissions without a global administrator boundary. | Critical | PASS |
| The user model omitted the email verification interface used by Laravel's verified middleware. | High | PASS for local enforcement; SMTP BLOCKED |
| Livewire persistent middleware and workspace changes require verification. | High | PASS for user management HTTP refresh and workspace invalidation |
| Device download integrity, upload validation, and manifest checksum work require review. | High | PARTIAL until real media and concurrency acceptance |
| Public HTTPS and remote Windows acceptance require the target infrastructure. | High | BLOCKED |

The Player API v1 and v2 and Windows Player 2.0.4 are compatibility requirements. No test in this audit uses the primary database or publishes an endpoint.

## Tenant boundary review

- Dashboard, activity log and login history derive company scope from authenticated workspace. Company listing restricts an ordinary user to their own company. Company mutation continues to require a super-admin. Tenant settings can change local application name and time zone; maintenance and global menus are restricted to global administrators.
- User services enforce active company, workspace, actor permission, privileged targets and role delegation. Global role and permission writes require a super-admin. Built-in roles and application permission namespaces are protected. The last eligible super-admin is protected on the account service's demotion, deletion and email-change paths. Approval and company activation remain distinct from email verification.
- Media pages and stream/upload actions scope folder and asset IDs to the workspace. The local resolver rejects traversal, symlinks and paths naming another company. The existing quota check serializes upload accounting with a company row lock. Uploads require a server-detected MIME and matching extension; browser previews return only allowed MIME types. Livewire's temporary endpoint now requires CMS authentication, verification, active company and media-create permissions.
- Playlist Studio, assignment, scheduling, devices, groups and sync use live workspace and device/company conditions. Admin Livewire snapshots carry the signed actor/workspace context; persistent middleware reruns current auth, verification, company, permissions and MFA. Authenticated reports, exports and counter reset retain their workspace and permission checks. Existing two-company scenarios cover representative read, edit, assignment, media and export routes.
- Device conditional and Range delivery run after credential, company and live assignment checks. Derived v2 schedule expansion is cached with company/device, UTC window and a digest of live schedule inputs, with a 90-second expiry. Media, assignment authorization, counters and device status are checked live. Full byte verification remains on media downloads.
