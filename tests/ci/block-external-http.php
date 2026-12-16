<?php
/**
 * Plugin Name: Block external HTTP in CI
 * Description: Keeps WordPress from making requests outside the site while the acceptance tests run.
 *
 * Installed only in the test site by tests/ci/run-acceptance. Requests to e.g.
 * api.wordpress.org on admin page loads can take long or fail, which made the
 * tests time out now and then. With this they fail right away instead.
 *
 * @see https://developer.wordpress.org/reference/classes/wp_http/block_request/
 */

if ( ! defined('WP_HTTP_BLOCK_EXTERNAL') ) {
  define('WP_HTTP_BLOCK_EXTERNAL', true);
}
