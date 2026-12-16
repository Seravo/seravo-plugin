<?php
namespace Seravo;

/**
 * Class Helpers
 *
 * Helpers for this plugin and other modules.
 */
class Helpers {

  /**
   * Check if this if the site is running in Vagrant
   *
   * @return bool
   */
  public static function is_development() {
     return \getenv('WP_ENV') === 'development';
  }

  /**
   * Check if this is a live production site
   *
   * @return bool
   */
  public static function is_production() {
     return \getenv('WP_ENV') === 'production';
  }

  /**
   * Check if this is staging shadow
   * There shouldn't be difference between this and production,
   * but might be useful in the future.
   *
   * @return bool
   */
  public static function is_staging() {
     return \getenv('WP_ENV') === 'staging';
  }

  /**
   * @return string Seravo Plugin version string. If SERAVO_PLUGIN_DEBUG is enabled, random number is appended.
   */
  public static function seravo_plugin_version() {
     $version = \get_file_data(SERAVO_PLUGIN_DIR . 'seravo-plugin.php', array( 'Version' ), 'plugin')[0];

     // Development cache bursting
     if ( \defined('SERAVO_PLUGIN_DEBUG') && SERAVO_PLUGIN_DEBUG ) {
       $version .= '.' . \random_int(10000, 99999);
     }

     return $version;
  }

  /**
   * Get PHP version in a safe way with multiple fallbacks. If version can't be detected,
   * return '7.0' as it's the lowest version currently supported (shouldn't happen).
   * @return string PHP version string.
   */
  public static function get_php_version() {
    if ( \defined('PHP_MAJOR_VERSION') ) {
      $version = PHP_MAJOR_VERSION;
      if ( \defined('PHP_MINOR_VERSION') ) {
        $version .= '.' . PHP_MINOR_VERSION;
        if ( \defined('PHP_RELEASE_VERSION') ) {
          $version .= '.' . PHP_RELEASE_VERSION;
        } else {
          $version .= '.0';
        }
      } else {
        $version .= '.0';
      }
      return $version;
    }

    $version = \phpversion();
    if ( $version !== false ) {
      return $version;
    }

    if ( \defined('PHP_VERSION') ) {
      return PHP_VERSION;
    }

    return '7.0.0';
  }

  /**
   * @param int $size      The size in bytes.
   * @param int $precision The amount of decimal places.
   * @return string The size in human readable format.
   */
  public static function human_file_size( $size, $precision = 2 ) {
    $i = 0;
    for ( $i = 0; ($size / 1024) > 0.9; ) {
      ++$i;
      $size /= 1024;
    }
    return \round($size, $precision) . array( 'B', 'kB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB' )[$i];
  }

  /**
   * Get IP range limits from CIDR range format. Index 0
   * is lower limit and index 1 upper limit.
   *
   * Example result:
   *  [0] => 3221250250,
   *  [1] => 3221254346,
   *
   * @param string $cidr IPv4 range in CIDR format (eg. xxx.xxx.xxx.xxx/20)
   * @return int[]|null Upper and lower limits in ip2long format, null if the range is invalid.
   * @version 1.0
   * @see https://gist.github.com/tott/7684443
   */
  public static function cidr_to_range( $cidr ) {
    // Without this check an entry with no prefix length would result in a range of all addresses
    if ( ! \is_string($cidr) || \preg_match('/^(\d{1,3}(\.\d{1,3}){3})\/(\d{1,2})$/D', $cidr, $matches) !== 1 || \ip2long($matches[1]) === false || (int) $matches[3] < 1 || (int) $matches[3] > 32 ) {
      return null;
    }

    $cidr = \explode('/', $cidr);
    $range = array();
    $range[0] = (\ip2long($cidr[0])) & ((-1 << (32 - (int) $cidr[1])));
    $range[1] = (int) ($range[0] + 2 ** (32 - (int) $cidr[1]) - 1);
    return $range;
  }

  /**
   * @param int[][] $range Upper and lower limits in ip2long format.
   * @param int     $ip    The IP to check in ip2long format.
   * @return bool Whether the IP is in range or not.
   */
  public static function ip_in_range( $range, $ip ) {
    foreach ( $range as $limits ) {
      if ( $ip >= $limits[0] && $ip <= $limits[1] ) {
        return true;
      }
    }
    return false;
  }

  /**
   * @param string $file The filepath to sanitize.
   * @return string Sanitized path.
   */
  public static function sanitize_full_path( $file ) {
    $path = \explode('/', $file);
    foreach ( $path as $index => $part ) {
      $path[$index] = \sanitize_file_name($part);
    }
    return \implode('/', $path);
  }

  /**
   * @return string Escaped adminer_url
   */
  public static function adminer_link() {
    if ( self::is_development() ) {
      return \esc_url(\str_replace('//', '//adminer.', \get_site_url()));
    }
    return \esc_url(\get_site_url(null, '.seravo/adminer'));
  }

  /**
   * Get the recommended PHP version.
   * @return string Recommended PHP version.
   */
  public static function get_recommended_php_version() {
    $php_config = self::parse_php_versions();

    if ( $php_config === array() || ! isset($php_config['PHP_DEFAULT_VERSION']) ) {
      // Couldn't parse the config. Return '0.0' which should hide any
      // "upgrade php" -notices as we don't know the actually recommended version.
      return '0.0';
    }

    return $php_config['PHP_DEFAULT_VERSION'];
  }

  /**
   * Get the current end of life PHP version.
   * @return string Current end of life PHP version.
   */
  public static function get_eol_php_version() {
    $php_config = self::parse_php_versions();

    if ( $php_config === array() || ! isset($php_config['PHP_EOL']) ) {
      // Couldn't parse the config. Return '0.0' which should hide any
      // "upgrade php" -notices as we don't know the actually recommended version.
      return '0.0';
    }

    $time = \time();
    $eol_version = '0.0';

    foreach ( $php_config['PHP_EOL'] as $version => $eol_time ) {
      if ( $time > intval($eol_time) ) {
        $eol_version = $version;
      }
    }

    return $eol_version;
  }

  /**
   * Parse available, recommended and EOL versions from /etc/php/versions.
   * @return array.
   */
  public static function parse_php_versions() {
    $php_config = get_transient('seravo_php_config');

    if ( $php_config !== false && $php_config !== array() ) {
      return $php_config;
    }

    $php_config = \parse_ini_file('/etc/php/versions');
    if ( $php_config === false ) {
      return array();
    }

    // Fix "supported versions" array
    $count = preg_match_all('/\d+.\d+/', $php_config['PHP_SUPPORTED_VERSIONS'], $versions);
    if ( $count === 0 || $versions === false ) {
      $php_config['PHP_SUPPORTED_VERSIONS'] = array();
    } else {
      $php_config['PHP_SUPPORTED_VERSIONS'] = $versions[0];
    }

    // Fix "EOL versions" array
    $count = preg_match_all('/(\d+.\d+)=(\d+)/', $php_config['PHP_EOL'], $eol);
    if ( $count === 0 || $versions === false ) {
      $php_config['PHP_EOL'] = array();
    } else {
      $php_config['PHP_EOL'] = array_combine($eol[1], $eol[2]);
    }

    // Cache for one hour
    set_transient('seravo_php_config', $php_config, HOUR_IN_SECONDS);

    return $php_config;
  }

  /**
   * Get the current network blog name.
   * @return false|string Current blog name or false on non-multisite.
   */
  public static function get_blog_name() {
    global $blog_id;

    if ( ! is_multisite() ) {
      return false;
    }

    $current_blog_details = get_blog_details(array( 'blog_id' => $blog_id ));
    if ( $current_blog_details === false ) {
      return false;
    }

    return $current_blog_details->blogname;
  }

}
