<?php
/**
 * Component REST controller.
 *
 * @package SpiderBoxes\API\Controllers
 */

declare(strict_types=1);

namespace SpiderBoxes\API\Controllers;

use SpiderBoxes\Core\ComponentFactory;
use SpiderBoxes\Database\DatabaseManager;
use WP_REST_Request;
use WP_REST_Server;

class ComponentController extends BaseController {

	public function __construct( private ComponentFactory $factory ) {}

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/components',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_components' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_component' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/components/(?P<id>[\\w-]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_component' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_component' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_component' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);
	}

	public function get_components( WP_REST_Request $request ) {
		$filters = array( '_order_by' => 'sort_order' );
		if ( $request->get_param( 'section_id' ) ) {
			$filters['section_id'] = absint( $request->get_param( 'section_id' ) );
		}

		return $this->success_response( DatabaseManager::get_repository( 'component' )->all( $filters )->values()->all() );
	}

	public function get_component( WP_REST_Request $request ) {
		$row = DatabaseManager::get_repository( 'component' )->find_by_id_or_slug( $request->get_param( 'id' ) );
		if ( ! $row ) {
			return $this->error_response( 'not_found', __( 'Component not found.', 'spider-boxes' ), 404 );
		}

		return $this->success_response( $row );
	}

	public function create_component( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$error  = $this->validate_required_fields( $params, array( 'type' ) );
		if ( $error ) {
			return $error;
		}

		$section_id = absint( $params['section_id'] ?? 0 );
		$created    = $this->factory->create_with_defaults(
			sanitize_key( (string) $params['type'] ),
			$section_id,
			$params
		);

		return $this->success_response( $created, __( 'Component created.', 'spider-boxes' ), 201 );
	}

	public function update_component( WP_REST_Request $request ) {
		$repo = DatabaseManager::get_repository( 'component' );
		$row  = $repo->find_by_id_or_slug( $request->get_param( 'id' ) );
		if ( ! $row ) {
			return $this->error_response( 'not_found', __( 'Component not found.', 'spider-boxes' ), 404 );
		}

		$params = $this->params( $request );
		$repo->update(
			(int) $row['id'],
			array(
				'title'       => sanitize_text_field( (string) ( $params['title'] ?? $row['title'] ) ),
				'description' => sanitize_textarea_field( (string) ( $params['description'] ?? $row['description'] ) ),
				'settings'    => $params['settings'] ?? $row['settings'],
				'sort_order'  => (int) ( $params['sort_order'] ?? $row['sort_order'] ),
				'is_active'   => isset( $params['is_active'] ) ? (int) (bool) $params['is_active'] : (int) $row['is_active'],
			)
		);

		return $this->success_response( $repo->find( (int) $row['id'] ) );
	}

	public function delete_component( WP_REST_Request $request ) {
		$repo = DatabaseManager::get_repository( 'component' );
		$row  = $repo->find_by_id_or_slug( $request->get_param( 'id' ) );
		if ( ! $row ) {
			return $this->error_response( 'not_found', __( 'Component not found.', 'spider-boxes' ), 404 );
		}
		$repo->delete( (int) $row['id'] );
		return $this->success_response( array( 'deleted' => true ) );
	}
}
