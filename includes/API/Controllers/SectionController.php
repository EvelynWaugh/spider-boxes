<?php
/**
 * Section REST controller.
 *
 * @package SpiderBoxes\API\Controllers
 */

declare(strict_types=1);

namespace SpiderBoxes\API\Controllers;

use SpiderBoxes\Core\TreeService;
use SpiderBoxes\Database\DatabaseManager;
use WP_REST_Request;
use WP_REST_Server;

class SectionController extends BaseController {

	public function __construct( private TreeService $tree_service ) {}

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/sections',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_sections' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_section' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/sections/(?P<id>[\\w-]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_section' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_section' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_section' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/sections/(?P<id>[\\w-]+)/tree',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_tree' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'save_tree' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);
	}

	public function get_sections() {
		$sections = DatabaseManager::get_repository( 'section' )->all( array( '_order_by' => 'sort_order' ) )->map(
			function ( array $section ): array {
				$tree = $this->tree_service->build_tree( $section );
				return array_merge( $section, array( 'components' => $tree['components'], 'fields' => $tree['fields'] ) );
			}
		)->values()->all();

		return $this->success_response( $sections );
	}

	public function get_section( WP_REST_Request $request ) {
		$tree = $this->tree_service->get_tree( $request->get_param( 'id' ) );
		if ( is_wp_error( $tree ) ) {
			return $tree;
		}

		return $this->success_response( $tree );
	}

	public function create_section( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$error  = $this->validate_required_fields( $params, array( 'title' ) );
		if ( $error ) {
			return $error;
		}

		$slug = DatabaseManager::unique_slug( 'section', (string) ( $params['slug'] ?? $params['title'] ) );
		$id   = DatabaseManager::get_repository( 'section' )->create(
			array(
				'slug'        => $slug,
				'type'        => sanitize_key( (string) ( $params['type'] ?? 'section' ) ),
				'title'       => sanitize_text_field( (string) $params['title'] ),
				'description' => sanitize_textarea_field( (string) ( $params['description'] ?? '' ) ),
				'context'     => sanitize_key( (string) ( $params['context'] ?? 'post' ) ),
				'screen'      => sanitize_key( (string) ( $params['screen'] ?? 'post' ) ),
				'priority'    => sanitize_key( (string) ( $params['priority'] ?? 'default' ) ),
				'sort_order'  => (int) ( $params['sort_order'] ?? 0 ),
				'settings'    => $params['settings'] ?? array(),
				'is_active'   => 1,
			)
		);

		return $this->success_response( $this->tree_service->get_tree( (int) $id ), __( 'Section created.', 'spider-boxes' ), 201 );
	}

	public function update_section( WP_REST_Request $request ) {
		$repo = DatabaseManager::get_repository( 'section' );
		$row  = $repo->find_by_id_or_slug( $request->get_param( 'id' ) );
		if ( ! $row ) {
			return $this->error_response( 'not_found', __( 'Section not found.', 'spider-boxes' ), 404 );
		}

		$params = $this->params( $request );
		$repo->update(
			(int) $row['id'],
			array(
				'title'       => sanitize_text_field( (string) ( $params['title'] ?? $row['title'] ) ),
				'description' => sanitize_textarea_field( (string) ( $params['description'] ?? $row['description'] ) ),
				'type'        => sanitize_key( (string) ( $params['type'] ?? $row['type'] ) ),
				'context'     => sanitize_key( (string) ( $params['context'] ?? $row['context'] ) ),
				'screen'      => sanitize_key( (string) ( $params['screen'] ?? $row['screen'] ) ),
				'priority'    => sanitize_key( (string) ( $params['priority'] ?? $row['priority'] ) ),
				'settings'    => $params['settings'] ?? $row['settings'],
				'is_active'   => isset( $params['is_active'] ) ? (int) (bool) $params['is_active'] : (int) $row['is_active'],
			)
		);

		return $this->success_response( $this->tree_service->get_tree( (int) $row['id'] ) );
	}

	public function delete_section( WP_REST_Request $request ) {
		$repo = DatabaseManager::get_repository( 'section' );
		$row  = $repo->find_by_id_or_slug( $request->get_param( 'id' ) );
		if ( ! $row ) {
			return $this->error_response( 'not_found', __( 'Section not found.', 'spider-boxes' ), 404 );
		}

		$component_repo = DatabaseManager::get_repository( 'component' );
		$field_repo     = DatabaseManager::get_repository( 'field' );
		assert( $component_repo instanceof \SpiderBoxes\Database\Repositories\ComponentRepository );
		assert( $field_repo instanceof \SpiderBoxes\Database\Repositories\FieldRepository );
		$ids = $component_repo->for_section( (int) $row['id'] )->pluck( 'id' )->all();
		$field_repo->delete_for_section_tree( (int) $row['id'], $ids );
		$component_repo->delete_for_section( (int) $row['id'] );
		$repo->delete( (int) $row['id'] );

		return $this->success_response( array( 'deleted' => true ) );
	}

	public function get_tree( WP_REST_Request $request ) {
		$tree = $this->tree_service->get_tree( $request->get_param( 'id' ) );
		return is_wp_error( $tree ) ? $tree : $this->success_response( $tree );
	}

	public function save_tree( WP_REST_Request $request ) {
		$result = $this->tree_service->save_tree( $request->get_param( 'id' ), $this->params( $request ) );
		return is_wp_error( $result ) ? $result : $this->success_response( $result, __( 'Section layout saved.', 'spider-boxes' ) );
	}
}
