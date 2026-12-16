# Audit log

Operations of Seravo Plugin that change something write an entry to
`/data/log/wp-settings.log`, so that it can be checked later who did what and
when. The log can be read on the Logs page in WP Admin.

## Format

The entries have the format of the other entries in `wp-settings.log`, followed
by `seravo-plugin`, the name of the operation and its details as JSON:

```
16/Dec/2026:08:30:00 +0000 User admin seravo-plugin search-replace {"from":"http://old.example","to":"https://new.example","all_tables":false,"network":false,"backup":true,"ip":"203.0.113.9"}
```

The user is `WP-CLI` when there's no logged in user. `ip` is the address the
request came from, if there was one.

## Logged operations

| Operation | Details |
|---|---|
| `search-replace` | `from`, `to`, `all_tables`, `network`, `backup`. Dry-runs aren't logged. |
| `command` | `command`: a command run from a postbox button, e.g. creating a backup or cleaning up the database. Dry-runs aren't logged. |
| `remove-cruft` | `type` (files, plugins or themes) and `cruft`, the entries to remove. |
| `enable-object-cache` | |
| `reset-shadow` | `shadow` |
| `set-php-version` | `from`, `to` |
| `update-seravo-plugin` | `from`: the version before the update. |
| `update-site-info` | `seravo_updates`, `contact_emails`, `slack_webhook` (only whether it's set). |
| `update-setting` | `setting`, `from`, `to`: a setting of Seravo Plugin (an option beginning with `seravo-`) was added or changed, whatever made the change. |
| `update-zone` | `domain`, `records`: the editable records sent. |
| `set-primary-domain` | `domain` |
| `publish-domain` | `domain` |
| `set-mail-forwards` | `domain`, `source`, `destinations` |
| `delete-mail-forwards` | `domain`, `source` |
| `purge-cache` | |
| `seravotest-login` | A login with the authentication key of the seravotest user. |

## Design choices

- **Existing log file.** The entries go to `wp-settings.log` instead of a new
  file, as the file is already there for changes to the site and nothing new
  needs to be rotated or shown in the log viewer.
- **Written when the operation starts.** An entry tells that the operation was
  started with the given details, not that it succeeded. That way there's an
  entry also when the operation fails or the request dies in the middle of it.
- **No secrets.** The log can be read by the admins of the site, so the
  address of the Slack webhook isn't logged.
- **One line per entry.** The details are JSON, which keeps values with line
  breaks in them on the line of the entry.
- **Only changes.** Operations that only read something, dry-runs included,
  aren't logged.

New operations are logged by calling `\Seravo\Logs::write_audit_log()`.
