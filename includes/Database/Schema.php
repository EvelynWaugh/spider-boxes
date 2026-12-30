<?php
/**
 * Custom table schema.
 *
 * @package SpiderBoxes\Database
 */

declare(strict_types=1);

namespace SpiderBoxes\Database;

/**
 * Creates and upgrades Spider Boxes tables.
 */
final class Schema {

	public const VERSION = '2.0.0';

	/**
	 * Create or upgrade all custom tables.
	 */
	public static function install(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$prefix          = $wpdb->prefix;

		$statements = array(
			"CREATE TABLE {$prefix}spider_boxes_fields (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				slug varchar(191) NOT NULL,
				type varchar(50) NOT NULL,
				name varchar(255) NOT NULL,
				title varchar(255) NOT NULL,
				description text,
				context varchar(50) DEFAULT 'default',
				parent_type varchar(20) DEFAULT '',
				parent_id bigint(20) unsigned DEFAULT 0,
				sort_order int(11) DEFAULT 0,
				value longtext,
				settings longtext,
				is_active tinyint(1) DEFAULT 1,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY slug (slug),
				KEY type (type),
				KEY context (context),
				KEY parent (parent_type, parent_id),
				KEY is_active (is_active)
			) $charset_collate;",
			"CREATE TABLE {$prefix}spider_boxes_meta (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				object_id bigint(20) unsigned NOT NULL,
				object_type varchar(50) NOT NULL,
				meta_key varchar(255) NOT NULL,
				meta_value longtext,
				context varchar(50) DEFAULT 'default',
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY object_meta (object_id, object_type, meta_key, context),
				KEY object_id (object_id),
				KEY object_type (object_type),
				KEY meta_key (meta_key),
				KEY context (context)
			) $charset_collate;",
			"CREATE TABLE {$prefix}spider_boxes_field_types (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				type varchar(191) NOT NULL,
				name varchar(255) NOT NULL,
				class_name varchar(255) DEFAULT NULL,
				icon varchar(100) DEFAULT 'editor-textcolor',
				description text,
				category varchar(50) DEFAULT 'basic',
				supports longtext,
				sort_order int(11) DEFAULT 0,
				is_active tinyint(1) DEFAULT 1,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY type (type),
				KEY is_active (is_active)
			) $charset_collate;",
			"CREATE TABLE {$prefix}spider_boxes_component_types (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				type varchar(191) NOT NULL,
				name varchar(255) NOT NULL,
				class_name varchar(255) DEFAULT NULL,
				icon varchar(100) DEFAULT 'layout',
				description text,
				category varchar(50) DEFAULT 'layout',
				supports longtext,
				parent varchar(50) DEFAULT '',
				children longtext,
				sort_order int(11) DEFAULT 0,
				is_active tinyint(1) DEFAULT 1,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY type (type),
				KEY is_active (is_active)
			) $charset_collate;",
			"CREATE TABLE {$prefix}spider_boxes_section_types (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				type varchar(191) NOT NULL,
				name varchar(255) NOT NULL,
				class_name varchar(255) DEFAULT NULL,
				icon varchar(100) DEFAULT 'welcome-widgets-menus',
				description text,
				category varchar(50) DEFAULT 'general',
				supports longtext,
				sort_order int(11) DEFAULT 0,
				is_active tinyint(1) DEFAULT 1,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY type (type),
				KEY is_active (is_active)
			) $charset_collate;",
			"CREATE TABLE {$prefix}spider_boxes_components (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				slug varchar(191) NOT NULL,
				type varchar(50) NOT NULL,
				title varchar(255) NOT NULL,
				description text,
				context varchar(50) DEFAULT 'default',
				section_id bigint(20) unsigned DEFAULT 0,
				parent_id bigint(20) unsigned DEFAULT 0,
				sort_order int(11) DEFAULT 0,
				settings longtext,
				is_active tinyint(1) DEFAULT 1,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY slug (slug),
				KEY type (type),
				KEY section_id (section_id),
				KEY parent_id (parent_id),
				KEY context (context),
				KEY is_active (is_active)
			) $charset_collate;",
			"CREATE TABLE {$prefix}spider_boxes_sections (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				slug varchar(191) NOT NULL,
				type varchar(50) NOT NULL,
				title varchar(255) NOT NULL,
				description text,
				context varchar(50) DEFAULT 'post',
				screen varchar(100) DEFAULT '',
				priority varchar(20) DEFAULT 'default',
				sort_order int(11) DEFAULT 0,
				settings longtext,
				is_active tinyint(1) DEFAULT 1,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY slug (slug),
				KEY type (type),
				KEY context (context),
				KEY screen (screen),
				KEY is_active (is_active)
			) $charset_collate;",
		);

		foreach ( $statements as $sql ) {
			dbDelta( $sql );
		}

		self::backfill_legacy_rows();
		update_option( 'spider_boxes_db_version', self::VERSION );
	}

	/**
	 * Fill slug/name columns for rows created before schema 2.0.0.
	 */
	private static function backfill_legacy_rows(): void {
		global $wpdb;

		$fields = $wpdb->prefix . 'spider_boxes_fields';
		$wpdb->query( "UPDATE {$fields} SET slug = CONCAT('field-', id) WHERE slug = '' OR slug IS NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "UPDATE {$fields} SET name = slug WHERE name = '' OR name IS NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$components = $wpdb->prefix . 'spider_boxes_components';
		$wpdb->query( "UPDATE {$components} SET slug = CONCAT('component-', id) WHERE slug = '' OR slug IS NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$sections = $wpdb->prefix . 'spider_boxes_sections';
		$wpdb->query( "UPDATE {$sections} SET slug = CONCAT('section-', id) WHERE slug = '' OR slug IS NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		foreach ( array( 'field_types', 'component_types', 'section_types' ) as $table ) {
			$full = $wpdb->prefix . 'spider_boxes_' . $table;
			$wpdb->query( "UPDATE {$full} SET name = type WHERE name = '' OR name IS NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
	}
}
