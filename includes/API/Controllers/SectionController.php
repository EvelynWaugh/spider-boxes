<?php
/**
 * Section REST Controller
 *
 * @package SpiderBoxes\API\Controllers
 */

namespace SpiderBoxes\API\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WP_Error;
use SpiderBoxes\Database\DatabaseManager;
use SpiderBoxes\Database\Models\Section;

/**
 * Section Controller Class
 */
class SectionController extends BaseController {

	/**
	 * Register routes
	 */
	public function register_routes() {

		// Sections endpoint.
		register_rest_route(
			$this->namespace,
			'/sections',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_sections' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_section' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
			)
		);

		// Single section endpoint.
		register_rest_route(
			$this->namespace,
			'/sections/(?P<id>[\\w-]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_section' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_section' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_section' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
			)
		);
	}

	/**
	 * Get sections
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_sections( $request ) {
		$context = $request->get_param( 'context' );
		$screen  = $request->get_param( 'screen' );

		try {
			$sections = Section::all(
				array(
					'context' => $context,
					'screen'  => $screen,
				)
			);

			// Convert models to config arrays.
			$response_data = array();
			foreach ( $sections as $section ) {
				$response_data[] = $section->to_config();
			}

			return rest_ensure_response( $response_data );
		} catch ( \Exception $e ) {
			return new WP_Error( 'sections_fetch_failed', __( 'Failed to fetch sections.', 'spider-boxes' ), array( 'status' => 500 ) );
		}
	}

	/**
	 * Get single section
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_section( $request ) {
		$id = $request->get_param( 'id' );

		try {
			$section = Section::find( $id );

			if ( ! $section ) {
				return new WP_Error( 'section_not_found', __( 'Section not found.', 'spider-boxes' ), array( 'status' => 404 ) );
			}

			return rest_ensure_response( $section->to_config() );
		} catch ( \Exception $e ) {
			return new WP_Error( 'section_fetch_failed', __( 'Failed to fetch section.', 'spider-boxes' ), array( 'status' => 500 ) );
		}
	}

	/**
	 * Create section
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_section( $request ) {
		$params = $request->get_json_params();

		if ( empty( $params ) ) {
			return new WP_Error( 'missing_data', __( 'Request data is required.', 'spider-boxes' ), array( 'status' => 400 ) );
		}

		$required_fields = array( 'id', 'type', 'title' );
		foreach ( $required_fields as $field ) {
			if ( empty( $params[ $field ] ) ) {
				// translators: %s is the name of the missing field.
				return new WP_Error( 'missing_field', sprintf( __( 'Missing required field: %s', 'spider-boxes' ), $field ), array( 'status' => 400 ) );
			}
		}

		try {
			$section_data = array(
				'id'          => sanitize_key( $params['id'] ),
				'type'        => sanitize_key( $params['type'] ),
				'title'       => sanitize_text_field( $params['title'] ),
				'description' => sanitize_textarea_field( $params['description'] ?? '' ),
				'context'     => sanitize_key( $params['context'] ?? 'default' ),
				'screen'      => sanitize_key( $params['screen'] ?? '' ),
				'settings'    => $params['settings'] ?? array(),
				'is_active'   => (bool) ( $params['is_active'] ?? true ),
			);

			$section = Section::create_and_save( $section_data );

			if ( ! $section ) {
				return new WP_Error( 'creation_failed', __( 'Failed to create section.', 'spider-boxes' ), array( 'status' => 500 ) );
			}

			return rest_ensure_response(
				array(
					'success' => true,
					'message' => __( 'Section created successfully.', 'spider-boxes' ),
					'section' => $section->to_config(),
				)
			);
		} catch ( \Exception $e ) {
			return new WP_Error( 'creation_failed', __( 'Failed to create section.', 'spider-boxes' ), array( 'status' => 500 ) );
		}
	}

	/**
	 * Update section
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_section( $request ) {
		$id     = $request->get_param( 'id' );
		$params = $request->get_json_params();

		if ( empty( $params ) ) {
			return new WP_Error( 'missing_data', __( 'Request data is required.', 'spider-boxes' ), array( 'status' => 400 ) );
		}

		try {
			$section = Section::find( $id );

			if ( ! $section ) {
				return new WP_Error( 'section_not_found', __( 'Section not found.', 'spider-boxes' ), array( 'status' => 404 ) );
			}

			// Update section attributes.
			$section->fill( $params );

			if ( ! $section->save() ) {
				return new WP_Error( 'update_failed', __( 'Failed to update section.', 'spider-boxes' ), array( 'status' => 500 ) );
			}

			return rest_ensure_response(
				array(
					'success' => true,
					'message' => __( 'Section updated successfully.', 'spider-boxes' ),
					'section' => $section->to_config(),
				)
			);
		} catch ( \Exception $e ) {
			return new WP_Error( 'update_failed', __( 'Failed to update section.', 'spider-boxes' ), array( 'status' => 500 ) );
		}
	}

	/**
	 * Delete section
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_section( $request ) {
		$id = $request->get_param( 'id' );

		if ( empty( $id ) ) {
			return new WP_Error( 'missing_id', __( 'Section ID is required.', 'spider-boxes' ), array( 'status' => 400 ) );
		}

		try {
			$section = Section::find( $id );

			if ( ! $section ) {
				return new WP_Error( 'section_not_found', __( 'Section not found.', 'spider-boxes' ), array( 'status' => 404 ) );
			}

			if ( ! $section->delete() ) {
				return new WP_Error( 'deletion_failed', __( 'Failed to delete section.', 'spider-boxes' ), array( 'status' => 500 ) );
			}

			return rest_ensure_response(
				array(
					'success' => true,
					'message' => __( 'Section deleted successfully.', 'spider-boxes' ),
				)
			);
		} catch ( \Exception $e ) {
			return new WP_Error( 'deletion_failed', __( 'Failed to delete section.', 'spider-boxes' ), array( 'status' => 500 ) );
		}
	}
}
