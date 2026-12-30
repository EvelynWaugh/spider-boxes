<?php
/**
 * Component type REST controller.
 *
 * @package SpiderBoxes\API\Controllers
 */

declare(strict_types=1);

namespace SpiderBoxes\API\Controllers;

use SpiderBoxes\Core\ComponentRegistry;
use SpiderBoxes\Core\FieldConfigGenerator;
use SpiderBoxes\Database\DatabaseManager;
use WP_REST_Request;
use WP_REST_Server;

class ComponentTypeController extends BaseController {

	public function __construct(
		private ComponentRegistry $component_registry,
		private FieldConfigGenerator $generator
	) {}

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/component-types',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_types' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_type' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/component-types/(?P<type>[\\w-]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_type' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_type' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_type' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/component-types/(?P<type>[\\w-]+)/config',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_config' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);
	}

	public function get_types() {
		return $this->success_response( $this->component_registry->get_all_component_types() );
	}

	public function get_type( WP_REST_Request $request ) {
		$type = $this->find_type( (string) $request->get_param( 'type' ) );
		if ( ! $type ) {
			return $this->error_response( 'not_found', __( 'Component type not found.', 'spider-boxes' ), 404 );
		}
		return $this->success_response( $type );
	}

	public function get_config( WP_REST_Request $request ) {
		$type = $this->find_type( (string) $request->get_param( 'type' ) );
		if ( ! $type ) {
			return $this->error_response( 'not_found', __( 'Component type not found.', 'spider-boxes' ), 404 );
		}

		return $this->success_response(
			array(
				'component_type' => $type,
				'config_fields'  => $this->generator->generate_component_config_fields( $type ),
			)
		);
	}

	public function create_type( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$error  = $this->validate_required_fields( $params, array( 'type' ) );
		if ( $error ) {
			return $error;
		}

		$type = sanitize_key( (string) $params['type'] );
		$id   = DatabaseManager::get_repository( 'component_type' )->create(
			array(
				'type'        => $type,
				'name'        => sanitize_text_field( (string) ( $params['name'] ?? $type ) ),
				'class_name'  => sanitize_text_field( (string) ( $params['class_name'] ?? '' ) ),
				'icon'        => sanitize_text_field( (string) ( $params['icon'] ?? 'layout' ) ),
				'description' => sanitize_textarea_field( (string) ( $params['description'] ?? '' ) ),
				'category'    => sanitize_key( (string) ( $params['category'] ?? 'layout' ) ),
				'supports'    => $params['supports'] ?? array(),
				'parent'      => sanitize_key( (string) ( $params['parent'] ?? '' ) ),
				'children'    => $params['children'] ?? array(),
				'sort_order'  => (int) ( $params['sort_order'] ?? 0 ),
				'is_active'   => 1,
			)
		);

		return $this->success_response( DatabaseManager::get_repository( 'component_type' )->find( (int) $id ), '', 201 );
	}

	public function update_type( WP_REST_Request $request ) {
		$repo = DatabaseManager::get_repository( 'component_type' );
		$row  = $repo->find_by_id_or_slug( $request->get_param( 'type' ) );
		if ( ! $row ) {
			return $this->error_response( 'not_found', __( 'Component type not found.', 'spider-boxes' ), 404 );
		}

		$params = $this->params( $request );
		$repo->update(
			(int) $row['id'],
			array(
				'name'        => sanitize_text_field( (string) ( $params['name'] ?? $row['name'] ) ),
				'class_name'  => sanitize_text_field( (string) ( $params['class_name'] ?? $row['class_name'] ) ),
				'description' => sanitize_textarea_field( (string) ( $params['description'] ?? $row['description'] ) ),
				'supports'    => $params['supports'] ?? $row['supports'],
				'is_active'   => isset( $params['is_active'] ) ? (int) (bool) $params['is_active'] : (int) $row['is_active'],
			)
		);

		return $this->success_response( $repo->find( (int) $row['id'] ) );
	}

	public function delete_type( WP_REST_Request $request ) {
		$repo = DatabaseManager::get_repository( 'component_type' );
		$row  = $repo->find_by_id_or_slug( $request->get_param( 'type' ) );
		if ( ! $row ) {
			return $this->error_response( 'not_found', __( 'Component type not found.', 'spider-boxes' ), 404 );
		}
		$repo->delete( (int) $row['id'] );
		return $this->success_response( array( 'deleted' => true ) );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function find_type( string $type ): ?array {
		foreach ( $this->component_registry->get_all_component_types() as $item ) {
			if ( (string) $item['type'] === $type ) {
				return $item;
			}
		}
		return null;
	}
}
