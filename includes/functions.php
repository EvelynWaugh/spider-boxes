<?php
/**
 * Public helper functions.
 *
 * @package SpiderBoxes
 */

declare(strict_types=1);

use SpiderBoxes\Core\ComponentRegistry;
use SpiderBoxes\Core\FieldRegistry;
use SpiderBoxes\Core\SectionRegistry;
use SpiderBoxes\Plugin;

if ( ! function_exists( 'spider_boxes' ) ) {
	/**
	 * Main plugin instance.
	 */
	function spider_boxes(): Plugin {
		return Plugin::get_instance();
	}
}

if ( ! function_exists( 'spider_boxes_register_field_type' ) ) {
	/**
	 * Register a field type.
	 *
	 * @param array<string, mixed> $config Type configuration.
	 */
	function spider_boxes_register_field_type( string $type, array $config ): bool {
		return spider_boxes()->get( FieldRegistry::class )->register_field_type( $type, $config );
	}
}

if ( ! function_exists( 'spider_boxes_register_field' ) ) {
	/**
	 * Register a field in the in-memory registry.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	function spider_boxes_register_field( string $id, array $args ): bool {
		return spider_boxes()->get( FieldRegistry::class )->register_field( $id, $args );
	}
}

if ( ! function_exists( 'spider_boxes_register_component_type' ) ) {
	/**
	 * Register a component type.
	 *
	 * @param array<string, mixed> $config Type configuration.
	 */
	function spider_boxes_register_component_type( string $type, array $config ): bool {
		return spider_boxes()->get( ComponentRegistry::class )->register_component_type( $type, $config );
	}
}

if ( ! function_exists( 'spider_boxes_register_section_type' ) ) {
	/**
	 * Register a section type.
	 *
	 * @param array<string, mixed> $config Type configuration.
	 */
	function spider_boxes_register_section_type( string $type, array $config ): bool {
		return spider_boxes()->get( SectionRegistry::class )->register_section_type( $type, $config );
	}
}

if ( ! function_exists( 'spider_boxes_register_section' ) ) {
	/**
	 * Register a section in the in-memory registry.
	 *
	 * @param array<string, mixed> $args Section arguments.
	 */
	function spider_boxes_register_section( string $id, array $args ): bool {
		return spider_boxes()->get( SectionRegistry::class )->register_section( $id, $args );
	}
}
