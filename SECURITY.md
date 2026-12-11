# Security policy

Report vulnerabilities privately through GitHub's private vulnerability reporting when enabled or through a private channel to a maintainer. Include the affected revision, impact and a test case using synthetic data. Keep passwords, session cookies, pairing codes, device tokens and signing material out of reports.

Use the maintained CMS branch and a Windows release with an audited Electron runtime. The CMS retains Player API v1/v2 compatibility with Windows Player 2.0.4. Verify release checksums and Authenticode signatures before distributing installers.

For a suspected exposure, restrict affected ingress, preserve redacted evidence, revoke the affected accounts or devices, and rotate the affected credentials. Plan app-key rotation separately because the key protects sessions and MFA secrets. [Backup and restore](docs/backup-restore.md)

Require reviewed pull requests and passing CMS, Windows and secret checks on the main branch. Dismiss stale reviews and restrict bypass, force pushes and branch deletion. Use least-privilege operators and require independent approval before release. The included workflow verifies changes and builds an unpacked Windows candidate.
