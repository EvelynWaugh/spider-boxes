<?php
/**
 * Default type seeder.
 *
 * @package SpiderBoxes\Database
 */

declare(strict_types=1);

namespace SpiderBoxes\Database;

use SpiderBoxes\Core\ComponentRegistry;
use SpiderBoxes\Core\FieldRegistry;
use SpiderBoxes\Core\SectionRegistry;
use SpiderBoxes\Plugin;

final class Seeder {

	public static function seed(): void {
		self::seed_field_types();
		self::seed_component_types();
		self::seed_section_types();
	}

	private static function seed_field_types(): void {
		$repo     = DatabaseManager::get_repository( 'field_type' );
		$registry = Plugin::get_instance()->get( FieldRegistry::class );

		foreach ( $registry->get_field_types() as $type => $config ) {
			if ( $repo->find_by( 'type', (string) $type ) ) {
				continue;
			}

			$repo->create(
				array(
					'type'        => $type,
					'name'        => ucwords( str_replace( array( '-', '_' ), ' ', (string) $type ) ),
					'class_name'  => $config['class_name'] ?? '',
					'icon'        => $config['icon'] ?? 'editor-textcolor',
					'description' => $config['description'] ?? '',
					'category'    => $config['category'] ?? 'basic',
					'supports'    => $config['supports'] ?? array(),
					'sort_order'  => $config['sort_order'] ?? 0,
					'is_active'   => 1,
				)
			);
		}
	}

	private static function seed_component_types(): void {
		$repo     = DatabaseManager::get_repository( 'component_type' );
		$registry = \SpiderBoxes\Plugin::get_instance()->get( ComponentRegistry::class );

		foreach ( $registry->get_component_types() as $type => $config ) {
			if ( $repo->find_by( 'type', (string) $type ) ) {
				continue;
			}

			$repo->create(
				array(
					'type'        => $type,
					'name'        => ucwords( str_replace( array( '-', '_' ), ' ', (string) $type ) ),
					'class_name'  => $config['class_name'] ?? '',
					'icon'        => $config['icon'] ?? 'layout',
					'description' => $config['description'] ?? '',
					'category'    => $config['category'] ?? 'layout',
					'supports'    => $config['supports'] ?? array(),
					'parent'      => $config['parent'] ?? '',
					'children'    => $config['children'] ?? array(),
					'sort_order'  => $config['sort_order'] ?? 0,
					'is_active'   => 1,
				)
			);
		}
	}

	private static function seed_section_types(): void {
		$repo     = DatabaseManager::get_repository( 'section_type' );
		$registry = \SpiderBoxes\Plugin::get_instance()->get( SectionRegistry::class );

		foreach ( $registry->get_section_types() as $type => $config ) {
			if ( $repo->find_by( 'type', (string) $type ) ) {
				continue;
			}

			$repo->create(
				array(
					'type'        => $type,
					'name'        => ucwords( str_replace( array( '-', '_' ), ' ', (string) $type ) ),
					'class_name'  => $config['class_name'] ?? '',
					'icon'        => $config['icon'] ?? 'welcome-widgets-menus',
					'description' => $config['description'] ?? '',
					'category'    => $config['category'] ?? 'general',
					'supports'    => $config['supports'] ?? array(),
					'sort_order'  => $config['sort_order'] ?? 0,
					'is_active'   => 1,
				)
			);
		}
	}
}
