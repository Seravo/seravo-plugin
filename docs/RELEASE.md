# Releasing new Seravo Plugin version

1. Make your changes
2. Bump Version in seravo-plugin.php
3. Create git tag, eg. `v1.13.0` (since v1.13.0 v-prefix is mandatory).
4. Create new GitHub release, <https://github.com/Seravo/seravo-plugin/releases> -> "Draft new release". Pick correct tag, describe changes, publish.

This will trigger GitHub action which releases version information as JSON, that is consumed by plugin update tool.
