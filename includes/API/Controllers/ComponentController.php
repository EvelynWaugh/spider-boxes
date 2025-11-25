<?php
/**
 * Component REST Controller
 *
 * @package SpiderBoxes\API\Controllers
 */

namespace SpiderBoxes\API\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WP_Error;
use SpiderBoxes\Database\DatabaseManager;
use SpiderBoxes\Database\Models\Component;

/**
 * Component Controller Class
 */
class ComponentController extends BaseController {

	/**
	 * Register routes
	 */
	public function register_routes() {

		// Components endpoint.
		register_rest_route(
			$this->namespace,
			'/components',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_components' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_component' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
			)
		);

		// Single component endpoint.
		register_rest_route(
			$this->namespace,
			'/components/(?P<id>[\\w-]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_component' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_component' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_component' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
			)
		);

		// Component creation with defaults endpoint.
		register_rest_route(
			$this->namespace,
			'/components/create-with-defaults',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_component_with_defaults' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
			)
		);
	}

	/**
	 * Get components
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_components( $request ) {
		$context = $request->get_param( 'context' );

		try {
			$components = Component::all( array( 'context' => $context ) );

			// Convert models to config arrays.
			$response_data = array();
			foreach ( $components as $component ) {
				$response_data[] = $component->to_config();
			}

			return rest_ensure_response( $response_data );
		} catch ( \Exception $e ) {
			return new WP_Error( 'components_fetch_failed', __( 'Failed to fetch components.', 'spider-boxes' ), array( 'status' => 500 ) );
		}
	}

	/**
	 * Get single component
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_component( $request ) {
		$id = $request->get_param( 'id' );

		try {
			$component = Component::find( $id );

			if ( ! $component ) {
				return new WP_Error( 'component_not_found', __( 'Component not found.', 'spider-boxes' ), array( 'status' => 404 ) );
			}

			return rest_ensure_response( $component->to_config() );
		} catch ( \Exception $e ) {
			return new WP_Error( 'component_fetch_failed', __( 'Failed to fetch component.', 'spider-boxes' ), array( 'status' => 500 ) );
		}
	}

	/**
	 * Create component
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_component( $request ) {
		$params = $request->get_json_params();

		if ( empty( $params ) ) {
			return new WP_Error( 'missing_data', __( 'Request data is required.', 'spider-boxes' ), array( 'status' => 400 ) );
		}

		$required_fields = array( 'id', 'type', 'title' );
		foreach ( $required_fields as $field ) {
			if ( empty( $params[ $field ] ) ) {
				return new WP_Error( 'missing_field', sprintf( __( 'Missing required field: %s', 'spider-boxes' ), $field ), array( 'status' => 400 ) );
			}
		}

		try {
			$component_data = array(
				'id'          => sanitize_key( $params['id'] ),
				'type'        => sanitize_key( $params['type'] ),
				'title'       => sanitize_text_field( $params['title'] ),
				'description' => sanitize_textarea_field( $params['description'] ?? '' ),
				'context'     => sanitize_key( $params['context'] ?? 'default' ),
				'settings'    => $params['settings'] ?? array(),
				'is_active'   => (bool) ( $params['is_active'] ?? true ),
			);

			$component = Component::create_and_save( $component_data );

			if ( ! $component ) {
				return new WP_Error( 'creation_failed', __( 'Failed to create component.', 'spider-boxes' ), array( 'status' => 500 ) );
			}

			return rest_ensure_response(
				array(
					'success'   => true,
					'message'   => __( 'Component created successfully.', 'spider-boxes' ),
					'component' => $component->to_config(),
				)
			);
		} catch ( \Exception $e ) {
			return new WP_Error( 'creation_failed', __( 'Failed to create component.', 'spider-boxes' ), array( 'status' => 500 ) );
		}
	}

	/**
	 * Update component
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_component( $request ) {
		$id     = $request->get_param( 'id' );
		$params = $request->get_json_params();

		if ( empty( $params ) ) {
			return new WP_Error( 'missing_data', __( 'Request data is required.', 'spider-boxes' ), array( 'status' => 400 ) );
		}

		try {
			$component = Component::find( $id );

			if ( ! $component ) {
				return new WP_Error( 'component_not_found', __( 'Component not found.', 'spider-boxes' ), array( 'status' => 404 ) );
			}

			// Update component attributes.
			$component->fill( $params );

			if ( ! $component->save() ) {
				return new WP_Error( 'update_failed', __( 'Failed to update component.', 'spider-boxes' ), array( 'status' => 500 ) );
			}

			return rest_ensure_response(
				array(
					'success'   => true,
					'message'   => __( 'Component updated successfully.', 'spider-boxes' ),
					'component' => $component->to_config(),
				)
			);
		} catch ( \Exception $e ) {
			return new WP_Error( 'update_failed', __( 'Failed to update component.', 'spider-boxes' ), array( 'status' => 500 ) );
		}
	}

	/**
	 * Delete component
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_component( $request ) {
		$id = $request->get_param( 'id' );

		if ( empty( $id ) ) {
			return new WP_Error( 'missing_id', __( 'Component ID is required.', 'spider-boxes' ), array( 'status' => 400 ) );
		}

		try {
			$component = Component::find( $id );

			if ( ! $component ) {
				return new WP_Error( 'component_not_found', __( 'Component not found.', 'spider-boxes' ), array( 'status' => 404 ) );
			}

			if ( ! $component->delete() ) {
				return new WP_Error( 'deletion_failed', __( 'Failed to delete component.', 'spider-boxes' ), array( 'status' => 500 ) );
			}

			return rest_ensure_response(
				array(
					'success' => true,
					'message' => __( 'Component deleted successfully.', 'spider-boxes' ),
				)
			);
		} catch ( \Exception $e ) {
			return new WP_Error( 'deletion_failed', __( 'Failed to delete component.', 'spider-boxes' ), array( 'status' => 500 ) );
		}
	}

	/**
	 * Create component with defaults
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_component_with_defaults( $request ) {
		$params = $request->get_json_params();

		if ( empty( $params ) ) {
			return new WP_Error( 'missing_data', __( 'Request data is required.', 'spider-boxes' ), array( 'status' => 400 ) );
		}

		$required_fields = array( 'type', 'id' );
		foreach ( $required_fields as $field ) {
			if ( empty( $params[ $field ] ) ) {
				return new WP_Error( 'missing_field', sprintf( __( 'Missing required field: %s', 'spider-boxes' ), $field ), array( 'status' => 400 ) );
			}
		}

		try {
			$component_registry = spider_boxes()->get_container()->get( 'componentRegistry' );
			$success            = $component_registry->create_component_with_defaults(
				sanitize_key( $params['id'] ),
				sanitize_key( $params['type'] ),
				$params['title'] ?? '',
				$params
			);

			if ( ! $success ) {
				return new WP_Error( 'creation_failed', __( 'Failed to create component with defaults.', 'spider-boxes' ), array( 'status' => 500 ) );
			}

			// Retrieve the created component.
			$component = Component::find( $params['id'] );

			return rest_ensure_response(
				array(
					'success'   => true,
					'message'   => __( 'Component created with defaults successfully.', 'spider-boxes' ),
					'component' => $component ? $component->to_config() : null,
				)
			);
		} catch ( \Exception $e ) {
			return new WP_Error( 'creation_failed', __( 'Failed to create component with defaults.', 'spider-boxes' ), array( 'status' => 500 ) );
		}
	}
}
