<?php
/**
 * PHPUnit bootstrap. Loads the Local WordPress install when available.
 *
 * @package SpiderBoxes\Tests
 */

declare(strict_types=1);

$plugin_dir = dirname( __DIR__ );
require_once $plugin_dir . '/vendor/autoload.php';

// Local by Flywheel exposes MySQL on a site-specific port.
if ( '3306' === (string) ini_get( 'mysqli.default_port' ) ) {
	ini_set( 'mysqli.default_port', '10004' );
	ini_set( 'pdo_mysql.default_port', '10004' );
}

$wp_load = dirname( $plugin_dir, 3 ) . '/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found at {$wp_load}\n" );
	exit( 1 );
}

require_once $wp_load;

if ( ! function_exists( 'spider_boxes' ) ) {
	require_once $plugin_dir . '/spider-boxes.php';
}

\SpiderBoxes\Database\DatabaseManager::migrate( true );
spider_boxes()->seed_defaults();
