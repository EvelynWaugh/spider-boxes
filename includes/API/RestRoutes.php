<?php
/**
 * REST route registrar.
 *
 * @package SpiderBoxes\API
 */

declare(strict_types=1);

namespace SpiderBoxes\API;

use SpiderBoxes\API\Controllers\ComponentController;
use SpiderBoxes\API\Controllers\ComponentTypeController;
use SpiderBoxes\API\Controllers\FieldController;
use SpiderBoxes\API\Controllers\FieldTypeController;
use SpiderBoxes\API\Controllers\ReviewController;
use SpiderBoxes\API\Controllers\SectionController;
use SpiderBoxes\API\Controllers\SectionTypeController;

class RestRoutes {

	/**
	 * @var array<string, object>
	 */
	private array $controllers = array();

	public function __construct(
		FieldTypeController $field_type,
		FieldController $field,
		ComponentTypeController $component_type,
		ComponentController $component,
		SectionTypeController $section_type,
		SectionController $section,
		ReviewController $review
	) {
		$this->controllers = apply_filters(
			'spider_boxes_rest_controllers',
			array(
				'field_type'     => $field_type,
				'field'          => $field,
				'component_type' => $component_type,
				'component'      => $component,
				'section_type'   => $section_type,
				'section'        => $section,
				'review'         => $review,
			)
		);

		$this->register_routes();
	}

	public function register_routes(): void {
		do_action( 'spider_boxes_before_register_rest_routes', 'spider-boxes/v1' );

		foreach ( $this->controllers as $name => $controller ) {
			if ( method_exists( $controller, 'register_routes' ) ) {
				$controller->register_routes();
				do_action( "spider_boxes_registered_{$name}_routes", $controller );
			}
		}

		do_action( 'spider_boxes_after_register_rest_routes', 'spider-boxes/v1' );
	}

	public function get_controller( string $name ): ?object {
		return $this->controllers[ $name ] ?? null;
	}

	/**
	 * @return array<string, object>
	 */
	public function get_controllers(): array {
		return $this->controllers;
	}
}
