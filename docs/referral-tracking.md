# Referral tracking operations

## Signing secret

The referral visitor cookie is signed with HMAC-SHA256 using the
`PARTNERSHIP_REFERRAL_HMAC_SECRET` environment variable. Configure it for the
PHP/Apache process through the host's protected environment or secret manager.
Use a randomly generated secret with at least 32 bytes of entropy, restrict
access to the service account, and restart PHP/Apache after changing it. Do not
put the value in source code, JavaScript, a committed `.env` file, or a
web-accessible file. If it is missing or too short, referral tracking fails
closed and the visitor sees a notice.

Generate a value in a trusted local shell with:

```powershell
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Set the generated value in the server's environment without printing it in
deployment logs. Rotating the secret invalidates existing signed visitor
cookies; visitors receive a new token on their next valid referral visit.

## Click-record retention

Referral click rows contain reseller IDs, timestamps, and random pseudonymous
tokens. Retain them for at most 90 days: this preserves the 30-day attribution
window and allows a limited period of operational analytics. Do not add IP
addresses, email addresses, or browser fingerprints. Restrict database access
to the application and authorized operators. Review any reporting needs before
shortening or extending retention.

The application does not run cleanup automatically. After confirming that
older click rows are no longer needed, an operator may run this maintenance
query periodically:

```sql
DELETE FROM referral_clicks
WHERE clicked_at < CURRENT_TIMESTAMP - INTERVAL 90 DAY;
```

For large tables, delete in bounded batches during a maintenance window and
repeat until no older rows remain.
