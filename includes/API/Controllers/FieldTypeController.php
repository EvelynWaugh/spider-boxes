<?php
/**
 * Field type REST controller.
 *
 * @package SpiderBoxes\API\Controllers
 */

declare(strict_types=1);

namespace SpiderBoxes\API\Controllers;

use SpiderBoxes\Core\FieldConfigGenerator;
use SpiderBoxes\Core\FieldRegistry;
use SpiderBoxes\Database\DatabaseManager;
use WP_REST_Request;
use WP_REST_Server;

class FieldTypeController extends BaseController {

	public function __construct(
		private FieldRegistry $field_registry,
		private FieldConfigGenerator $generator
	) {}

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/field-types',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_field_types' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_field_type' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/field-types/(?P<type>[\\w-]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_field_type' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_field_type' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_field_type' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/field-types/(?P<type>[\\w-]+)/config',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_config' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);
	}

	public function get_field_types() {
		return $this->success_response( $this->field_registry->get_all_field_types() );
	}

	public function get_field_type( WP_REST_Request $request ) {
		$type = $this->find_type( (string) $request->get_param( 'type' ) );
		if ( ! $type ) {
			return $this->error_response( 'not_found', __( 'Field type not found.', 'spider-boxes' ), 404 );
		}

		return $this->success_response( $type );
	}

	public function get_config( WP_REST_Request $request ) {
		$type = $this->find_type( (string) $request->get_param( 'type' ) );
		if ( ! $type ) {
			return $this->error_response( 'not_found', __( 'Field type not found.', 'spider-boxes' ), 404 );
		}

		return $this->success_response(
			array(
				'field_type'    => $type,
				'config_fields' => $this->generator->generate_config_fields( $type ),
			)
		);
	}

	public function create_field_type( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$error  = $this->validate_required_fields( $params, array( 'type' ) );
		if ( $error ) {
			return $error;
		}

		$type = sanitize_key( (string) $params['type'] );
		$id   = DatabaseManager::get_repository( 'field_type' )->create(
			array(
				'type'        => $type,
				'name'        => sanitize_text_field( (string) ( $params['name'] ?? $type ) ),
				'class_name'  => sanitize_text_field( (string) ( $params['class_name'] ?? '' ) ),
				'icon'        => sanitize_text_field( (string) ( $params['icon'] ?? 'editor-textcolor' ) ),
				'description' => sanitize_textarea_field( (string) ( $params['description'] ?? '' ) ),
				'category'    => sanitize_key( (string) ( $params['category'] ?? 'basic' ) ),
				'supports'    => $params['supports'] ?? array(),
				'sort_order'  => (int) ( $params['sort_order'] ?? 0 ),
				'is_active'   => 1,
			)
		);

		return $this->success_response( DatabaseManager::get_repository( 'field_type' )->find( (int) $id ), '', 201 );
	}

	public function update_field_type( WP_REST_Request $request ) {
		$repo = DatabaseManager::get_repository( 'field_type' );
		$row  = $repo->find_by_id_or_slug( $request->get_param( 'type' ) );
		if ( ! $row ) {
			return $this->error_response( 'not_found', __( 'Field type not found.', 'spider-boxes' ), 404 );
		}

		$params = $this->params( $request );
		$repo->update(
			(int) $row['id'],
			array(
				'name'        => sanitize_text_field( (string) ( $params['name'] ?? $row['name'] ) ),
				'class_name'  => sanitize_text_field( (string) ( $params['class_name'] ?? $row['class_name'] ) ),
				'icon'        => sanitize_text_field( (string) ( $params['icon'] ?? $row['icon'] ) ),
				'description' => sanitize_textarea_field( (string) ( $params['description'] ?? $row['description'] ) ),
				'category'    => sanitize_key( (string) ( $params['category'] ?? $row['category'] ) ),
				'supports'    => $params['supports'] ?? $row['supports'],
				'sort_order'  => (int) ( $params['sort_order'] ?? $row['sort_order'] ),
				'is_active'   => isset( $params['is_active'] ) ? (int) (bool) $params['is_active'] : (int) $row['is_active'],
			)
		);

		return $this->success_response( $repo->find( (int) $row['id'] ) );
	}

	public function delete_field_type( WP_REST_Request $request ) {
		$repo = DatabaseManager::get_repository( 'field_type' );
		$row  = $repo->find_by_id_or_slug( $request->get_param( 'type' ) );
		if ( ! $row ) {
			return $this->error_response( 'not_found', __( 'Field type not found.', 'spider-boxes' ), 404 );
		}
		$repo->delete( (int) $row['id'] );
		return $this->success_response( array( 'deleted' => true ) );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function find_type( string $type ): ?array {
		foreach ( $this->field_registry->get_all_field_types() as $item ) {
			if ( (string) $item['type'] === $type || (string) ( $item['id'] ?? '' ) === $type ) {
				return $item;
			}
		}

		return null;
	}
}
