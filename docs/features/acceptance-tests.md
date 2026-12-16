# Acceptance tests

The plugin is tested in a real WordPress site with a headless browser. The
tests are written with [Robot Framework](https://robotframework.org/) and
[SeleniumLibrary](https://robotframework.org/SeleniumLibrary/), and they run in
the `docker.io/seravo/wordpress:ci` image, which has both of them, Chrome and
ChromeDriver installed along with the `wp-*` commands of Seravo.

## Running the tests

With Docker installed, run:

```bash
tests/ci/run-acceptance
```

The script prints where the Robot Framework report was written. To keep the
files in a known place, give an empty or non-existent directory as an argument:

```bash
tests/ci/run-acceptance /tmp/acceptance
```

The same script runs in the `Acceptance` workflow on GitHub, which uploads the
report, with screenshots of failed tests, as the `robot-report` artifact.

## How it works

1. `tests/ci/run-acceptance` copies the WordPress project bundled in the image
   (`/usr/share/seravo/wordpress`) to a work directory and replaces the plugin
   in it with an empty directory. It also puts `tests/ci/seravo-ci` in the
   project as `.seravo-ci`, and `tests/ci/block-external-http.php` as a
   must-use plugin.
2. It starts the image with the project mounted at `/data/wordpress` and the
   plugin checkout mounted read-only at
   `htdocs/wp-content/mu-plugins/seravo-plugin`.
3. The image installs and starts WordPress, then runs `.seravo-ci` as the
   WordPress user and exits with its exit code.
4. `.seravo-ci` creates an administrator with a random password and runs the
   suites in `tests/robot` against the site. If they fail, it prints the slow
   request and access logs of the site.

## Writing tests

Suites go in `tests/robot`. Shared keywords and variables are in
`tests/robot/resources.resource`. The suite setup in `admin-pages.robot` logs
in as an administrator, so its tests start in WP Admin.

The last test in `admin-pages.robot` fails if any PHP error, warning, notice or
deprecation was raised in the plugin's files during the run. It reads
`/data/log/php-error.log`, so keep it the last test of the last suite.

## Design choices

- **Bundled project instead of `composer install`.** The image normally runs
  `composer install` for the project when it starts. Using the project that is
  already installed in the image means nothing is downloaded at start, and the
  tests don't depend on Packagist, WPackagist or GitHub being reachable.
- **Image pinned by digest.** The `ci` tag is rebuilt often. Like the actions
  in the workflows, the image is pinned so that the code run in CI only
  changes on purpose. To update it, pull `docker.io/seravo/wordpress:ci` and
  put its digest in `tests/ci/run-acceptance`. `SERAVO_CI_IMAGE` overrides the
  image for a single run.
- **Plugin mounted read-only.** The tests can't change the checkout. The image
  tries to change the owner of the files on start, and the errors from that
  in the output are expected.
- **No requests outside the site.** `tests/ci/block-external-http.php` is
  installed as a must-use plugin in the test site and sets
  `WP_HTTP_BLOCK_EXTERNAL`, and the password of the test user is marked as
  already checked against haveibeenpwned.com. Requests to WordPress.org and
  the password check on login sometimes took long enough in GitHub Actions to
  time out the login. Blocked requests fail right away, so the errors about
  them in the output are expected.
- **Own test user.** The password of the user the image creates isn't known
  to the script, so a separate administrator is created for each run.
- **No root.** The image refuses to run WordPress as root. When the script is
  run as root, the files are owned by user 1001 instead.

## Limitations

- The site runs with `WP_ENV=development`. Postboxes and pages available only
  in production, like the Domains page and HTTP statistics, are not shown and
  can't be tested this way.
- Features that call the Seravo APIs (SWD, Container API) have no API to call
  in the container.
