# Backup and restore

Back up the MySQL schema and data, the private and legacy media directories, the deployed release and its checksum, and the protected configuration separately. The original `APP_KEY` is required to recover encrypted MFA secrets. Record the release and migration state, backup time, checksums and responsible operator. Encrypt backups, restrict access and keep a copy outside the hosting account. Take a consistent snapshot of DB and media by pausing writes or using coordinated infrastructure snapshots.

## Restore verification

1. Restore into a fresh isolated schema and storage directory. Use unique DB credentials and block production ingress, real mail delivery and public device access.
2. Load the matching release and protected key. Compare row counts and restore known media from the backup. Run `php artisan cms:media-checksums --verify` and investigate mismatches before use.
3. Verify login, MFA recovery procedures, workspace access, a representative playlist, authorized media Range and Proof of Play history. Record the observed recovery time and last restored event.

## Rollback

Pause ingress and queue workers if a release fails. Preserve the failed release and diagnostic evidence. Repoint the web server or release symlink to the previous verified version only after reviewing schema compatibility. The new MFA and media checksum columns are additive. Avoid running an automatic down migration because that discards security and integrity state. If schema restoration is necessary, restore the coordinated backup to a separate database, verify it, then intentionally switch the app configuration. Rebuild caches, restart workers, and repeat the health, auth and device checks before reopening ingress. Account for events and uploads created after the backup.
