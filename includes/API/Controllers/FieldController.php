<?php
/**
 * Field REST controller.
 *
 * @package SpiderBoxes\API\Controllers
 */

declare(strict_types=1);

namespace SpiderBoxes\API\Controllers;

use SpiderBoxes\API\Middleware\PermissionMiddleware;
use SpiderBoxes\Database\DatabaseManager;
use SpiderBoxes\Database\Models\Field;
use SpiderBoxes\Storage\StorageManager;
use WP_REST_Request;
use WP_REST_Server;

class FieldController extends BaseController {

	public function __construct( private StorageManager $storage ) {}

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/fields',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_fields' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_field' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/fields/(?P<id>[\\w-]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_field' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_field' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_field' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/field-value',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_field_value' ),
					'permission_callback' => array( PermissionMiddleware::class , 'can_edit_object' ),
					'args'                => array(
						'object_id'   => array( 'required' => true ),
						'object_type' => array( 'required' => true ),
						'meta_key'    => array( 'required' => true ),
					),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_field_value' ),
					'permission_callback' => array( PermissionMiddleware::class, 'can_edit_object' ),
				),
			)
		);
	}

	public function get_fields( WP_REST_Request $request ) {
		$context = sanitize_key( (string) $request->get_param( 'context' ) );
		$filters = array( '_order_by' => 'title' );
		if ( '' !== $context ) {
			$filters['context'] = $context;
		}
		if ( 'library' === $request->get_param( 'scope' ) ) {
			$filters['parent_type'] = '';
		}

		$fields = DatabaseManager::get_repository( 'field' )->all( $filters )->map(
			static fn( array $row ): array => Field::from_database( $row )->to_array()
		)->values()->all();

		return $this->success_response( $fields );
	}

	public function get_field( WP_REST_Request $request ) {
		$row = DatabaseManager::get_repository( 'field' )->find_by_id_or_slug( $request->get_param( 'id' ) );
		if ( ! $row ) {
			return $this->error_response( 'not_found', __( 'Field not found.', 'spider-boxes' ), 404 );
		}

		return $this->success_response( Field::from_database( $row )->to_array() );
	}

	public function create_field( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$error  = $this->validate_required_fields( $params, array( 'type', 'title' ) );
		if ( $error ) {
			return $error;
		}

		$slug = DatabaseManager::unique_slug( 'field', (string) ( $params['slug'] ?? $params['name'] ?? $params['title'] ) );
		$id   = DatabaseManager::get_repository( 'field' )->create( $this->normalize( $params, $slug ) );
		if ( false === $id ) {
			return $this->error_response( 'create_failed', __( 'Could not create field.', 'spider-boxes' ), 500 );
		}

		$row = DatabaseManager::get_repository( 'field' )->find( (int) $id );
		return $this->success_response( $row, __( 'Field created.', 'spider-boxes' ), 201 );
	}

	public function update_field( WP_REST_Request $request ) {
		$repo = DatabaseManager::get_repository( 'field' );
		$row  = $repo->find_by_id_or_slug( $request->get_param( 'id' ) );
		if ( ! $row ) {
			return $this->error_response( 'not_found', __( 'Field not found.', 'spider-boxes' ), 404 );
		}

		$params = $this->params( $request );
		$slug   = isset( $params['slug'] ) ? DatabaseManager::unique_slug( 'field', (string) $params['slug'], (int) $row['id'] ) : (string) $row['slug'];
		$repo->update( (int) $row['id'], $this->normalize( array_merge( $row, $params ), $slug ) );

		return $this->success_response( $repo->find( (int) $row['id'] ), __( 'Field updated.', 'spider-boxes' ) );
	}

	public function delete_field( WP_REST_Request $request ) {
		$repo = DatabaseManager::get_repository( 'field' );
		$row  = $repo->find_by_id_or_slug( $request->get_param( 'id' ) );
		if ( ! $row ) {
			return $this->error_response( 'not_found', __( 'Field not found.', 'spider-boxes' ), 404 );
		}

		$repo->delete( (int) $row['id'] );
		return $this->success_response( array( 'deleted' => true ) );
	}

	public function get_field_value( WP_REST_Request $request ) {
		$value = $this->storage->get(
			absint( $request->get_param( 'object_id' ) ),
			sanitize_key( (string) $request->get_param( 'object_type' ) ),
			sanitize_text_field( (string) $request->get_param( 'meta_key' ) ),
			sanitize_key( (string) ( $request->get_param( 'context' ) ?: 'default' ) )
		);

		return $this->success_response( array( 'value' => $value ) );
	}

	public function save_field_value( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$error  = $this->validate_required_fields( $params, array( 'object_id', 'object_type', 'meta_key' ) );
		if ( $error ) {
			return $error;
		}

		$this->storage->set(
			absint( $params['object_id'] ),
			sanitize_key( (string) $params['object_type'] ),
			sanitize_text_field( (string) $params['meta_key'] ),
			$params['meta_value'] ?? '',
			sanitize_key( (string) ( $params['context'] ?? 'default' ) )
		);

		return $this->success_response( array( 'saved' => true ) );
	}

	/**
	 * @param array<string, mixed> $params Incoming data.
	 * @return array<string, mixed>
	 */
	private function normalize( array $params, string $slug ): array {
		$settings = $params['settings'] ?? array();
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		foreach ( array( 'placeholder', 'options', 'multiple', 'required', 'min', 'max', 'step', 'rows', 'mime_types', 'fields' ) as $key ) {
			if ( array_key_exists( $key, $params ) ) {
				$settings[ $key ] = $params[ $key ];
			}
		}

		return array(
			'slug'        => $slug,
			'type'        => sanitize_key( (string) ( $params['type'] ?? 'text' ) ),
			'name'        => $slug,
			'title'       => sanitize_text_field( (string) ( $params['title'] ?? $slug ) ),
			'description' => sanitize_textarea_field( (string) ( $params['description'] ?? '' ) ),
			'context'     => sanitize_key( (string) ( $params['context'] ?? 'default' ) ),
			'parent_type' => sanitize_key( (string) ( $params['parent_type'] ?? '' ) ),
			'parent_id'   => absint( $params['parent_id'] ?? 0 ),
			'sort_order'  => (int) ( $params['sort_order'] ?? 0 ),
			'value'       => $params['value'] ?? '',
			'settings'    => $settings,
			'is_active'   => isset( $params['is_active'] ) ? (int) (bool) $params['is_active'] : 1,
		);
	}
}
