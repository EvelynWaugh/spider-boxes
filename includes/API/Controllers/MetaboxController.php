<?php
/**
 * Metabox Controller
 *
 * Generic controller for rendering any registered section/component/field structure in React.
 *
 * @package SpiderBoxes\API\Controllers
 */

namespace SpiderBoxes\API\Controllers;

use SpiderBoxes\Core\SectionRegistry;
use SpiderBoxes\Core\ComponentRegistry;
use SpiderBoxes\Core\FieldRegistry;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Metabox Controller Class
 *
 * Provides REST endpoints for fetching any registered metabox structure
 * and saving field values to post_meta, comment_meta, or term_meta.
 */
class MetaboxController extends BaseController {

	/**
	 * Section Registry
	 *
	 * @var SectionRegistry
	 */
	protected $section_registry;

	/**
	 * Component Registry
	 *
	 * @var ComponentRegistry
	 */
	protected $component_registry;

	/**
	 * Field Registry
	 *
	 * @var FieldRegistry
	 */
	protected $field_registry;

	/**
	 * Constructor
	 *
	 * @param SectionRegistry   $section_registry   Section registry instance.
	 * @param ComponentRegistry $component_registry Component registry instance.
	 * @param FieldRegistry     $field_registry     Field registry instance.
	 */
	public function __construct(
		SectionRegistry $section_registry,
		ComponentRegistry $component_registry,
		FieldRegistry $field_registry
	) {
		$this->section_registry   = $section_registry;
		$this->component_registry = $component_registry;
		$this->field_registry     = $field_registry;
	}

	/**
	 * Register routes
	 */
	public function register_routes() {
		// Get section structure by section_id
		register_rest_route(
			$this->namespace,
			'/metabox/structure',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_structure' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'section_id' => array(
						'required'          => true,
						'type'              => 'string',
						'description'       => 'The section ID to fetch structure for',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'context'    => array(
						'required'          => false,
						'type'              => 'string',
						'default'           => 'post',
						'description'       => 'The context (post, comment, term)',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'object_id'  => array(
						'required'    => false,
						'type'        => 'integer',
						'default'     => 0,
						'description' => 'The object ID (post_id, comment_id, term_id) to load existing values',
					),
				),
			)
		);

		// Save field values to meta
		register_rest_route(
			$this->namespace,
			'/metabox/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_meta' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'args'                => array(
					'context'    => array(
						'required'          => true,
						'type'              => 'string',
						'description'       => 'The context (post, comment, term)',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'object_id'  => array(
						'required'    => true,
						'type'        => 'integer',
						'description' => 'The object ID (post_id, comment_id, term_id)',
					),
					'fields'     => array(
						'required'    => true,
						'type'        => 'object',
						'description' => 'Field values as key-value pairs',
					),
					'section_id' => array(
						'required'          => true,
						'type'              => 'string',
						'description'       => 'The section ID for validation',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Get metabox structure
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_structure( $request ) {
		$section_id = $request->get_param( 'section_id' );
		$context    = $request->get_param( 'context' );
		$object_id  = $request->get_param( 'object_id' );

		// Get section
		$section = $this->section_registry->get_section( $section_id );

		if ( ! $section ) {
			return new WP_Error(
				'section_not_found',
				sprintf( 'Section with ID "%s" not found', $section_id ),
				array( 'status' => 404 )
			);
		}

		// Get all components and filter by context.
		$all_components   = $this->component_registry->get_components();
		$components_array = array();

		foreach ( $all_components as $comp_id => $component ) {
			// Filter by context.
			if ( isset( $component['context'] ) && $component['context'] === $context ) {
				// Ensure id is set.
				if ( ! isset( $component['id'] ) ) {
					$component['id'] = $comp_id;
				}
				$components_array[] = $component;
			}
		}

		// Get all fields for this context.
		$all_fields = $this->field_registry->get_all_fields( '', $context );

		// Convert fields to array format for React.
		$fields_array = array();
		foreach ( $all_fields as $field_id => $field ) {
			// Convert Field model or array to array.
			if ( is_object( $field ) && method_exists( $field, 'to_array' ) ) {
				$field_data = $field->to_array();
			} elseif ( is_array( $field ) ) {
				$field_data = $field;
			} else {
				continue;
			}

			// Ensure id is set.
			if ( ! isset( $field_data['id'] ) ) {
				$field_data['id'] = $field_id;
			}

			// Load existing meta value if object_id provided.
			if ( $object_id > 0 ) {
				$meta_value          = $this->get_meta_value( $context, $object_id, $field_id );
				$field_data['value'] = $meta_value !== '' ? $meta_value : ( $field_data['default'] ?? null );
			} else {
				// Use default value from field config, ensuring proper type.
				$default_value = $field_data['default'] ?? null;

				// Fix array defaults for non-array field types.
				if ( is_array( $default_value ) && ! in_array( $field_data['type'], array( 'repeater', 'multi-select' ), true ) ) {
					$default_value = null;
				}

				$field_data['value'] = $default_value;
			}

			$fields_array[ $field_id ] = $field_data;
		}

		// Build response.
		$response = array(
			'section'    => array_merge(
				array( 'id' => $section_id ),
				$section
			),
			'components' => $components_array,
			'fields'     => $fields_array,
		);

		/**
		 * Filter the metabox structure before sending to React
		 *
		 * @param array  $response   Structure data
		 * @param string $section_id Section ID
		 * @param string $context    Context (post, comment, term)
		 * @param int    $object_id  Object ID
		 */
		$response = apply_filters( 'spider_boxes_metabox_structure', $response, $section_id, $context, $object_id );

		return new WP_REST_Response( $response, 200 );
	}

	/**
	 * Save field values to meta
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function save_meta( $request ) {
		$context    = $request->get_param( 'context' );
		$object_id  = $request->get_param( 'object_id' );
		$fields     = $request->get_param( 'fields' );
		$section_id = $request->get_param( 'section_id' );

		// Validate context
		$valid_contexts = array( 'post', 'comment', 'term' );
		if ( ! in_array( $context, $valid_contexts, true ) ) {
			return new WP_Error(
				'invalid_context',
				'Invalid context. Must be one of: post, comment, term',
				array( 'status' => 400 )
			);
		}

		// Validate object exists
		if ( ! $this->object_exists( $context, $object_id ) ) {
			return new WP_Error(
				'object_not_found',
				sprintf( '%s with ID %d not found', ucfirst( $context ), $object_id ),
				array( 'status' => 404 )
			);
		}

		// Get registered fields for validation
		$registered_fields = $this->field_registry->get_all_fields( '', $context );

		$saved_fields = array();
		$errors       = array();

		// Save each field
		foreach ( $fields as $field_id => $value ) {
			$field = $registered_fields->get( $field_id );

			if ( ! $field ) {
				$errors[] = sprintf( 'Field "%s" not registered', $field_id );
				continue;
			}

			/**
			 * Filter field value before saving
			 *
			 * @param mixed  $value     Field value
			 * @param string $field_id  Field ID
			 * @param array  $field     Field config
			 * @param string $context   Context (post, comment, term)
			 * @param int    $object_id Object ID
			 */
			$value = apply_filters( 'spider_boxes_before_save_field', $value, $field_id, $field, $context, $object_id );

			// Save meta
			$result = $this->save_meta_value( $context, $object_id, $field_id, $value );

			if ( $result ) {
				$saved_fields[] = $field_id;

				/**
				 * Action after field is saved
				 *
				 * @param string $field_id  Field ID
				 * @param mixed  $value     Field value
				 * @param array  $field     Field config
				 * @param string $context   Context (post, comment, term)
				 * @param int    $object_id Object ID
				 */
				do_action( 'spider_boxes_after_save_field', $field_id, $value, $field, $context, $object_id );
			} else {
				$errors[] = sprintf( 'Failed to save field "%s"', $field_id );
			}
		}

		/**
		 * Action after all fields are saved
		 *
		 * @param array  $saved_fields Saved field IDs
		 * @param string $section_id   Section ID
		 * @param string $context      Context (post, comment, term)
		 * @param int    $object_id    Object ID
		 */
		do_action( 'spider_boxes_after_save_metabox', $saved_fields, $section_id, $context, $object_id );

		$response = array(
			'success'      => true,
			'saved_fields' => $saved_fields,
			'saved_count'  => count( $saved_fields ),
			'errors'       => $errors,
			'message'      => sprintf(
				'Saved %d field(s) successfully',
				count( $saved_fields )
			),
		);

		return new WP_REST_Response( $response, 200 );
	}

	/**
	 * Get meta value
	 *
	 * @param string $context   Context (post, comment, term).
	 * @param int    $object_id Object ID.
	 * @param string $meta_key  Meta key.
	 * @return mixed
	 */
	private function get_meta_value( $context, $object_id, $meta_key ) {
		switch ( $context ) {
			case 'post':
				return get_post_meta( $object_id, $meta_key, true );
			case 'comment':
				return get_comment_meta( $object_id, $meta_key, true );
			case 'term':
				return get_term_meta( $object_id, $meta_key, true );
			default:
				return '';
		}
	}

	/**
	 * Save meta value
	 *
	 * @param string $context   Context (post, comment, term).
	 * @param int    $object_id Object ID.
	 * @param string $meta_key  Meta key.
	 * @param mixed  $value     Meta value.
	 * @return bool|int
	 */
	private function save_meta_value( $context, $object_id, $meta_key, $value ) {
		switch ( $context ) {
			case 'post':
				return update_post_meta( $object_id, $meta_key, $value );
			case 'comment':
				return update_comment_meta( $object_id, $meta_key, $value );
			case 'term':
				return update_term_meta( $object_id, $meta_key, $value );
			default:
				return false;
		}
	}

	/**
	 * Check if object exists
	 *
	 * @param string $context   Context (post, comment, term).
	 * @param int    $object_id Object ID.
	 * @return bool
	 */
	private function object_exists( $context, $object_id ) {
		switch ( $context ) {
			case 'post':
				return get_post( $object_id ) !== null;
			case 'comment':
				return get_comment( $object_id ) !== false;
			case 'term':
				return get_term( $object_id ) !== null && ! is_wp_error( get_term( $object_id ) );
			default:
				return false;
		}
	}

	/**
	 * Check permission
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return bool
	 */
	public function check_permission( $request ) {
		$context = $request->get_param( 'context' );

		// Check capability based on context
		switch ( $context ) {
			case 'post':
				return current_user_can( 'edit_posts' );
			case 'comment':
				return current_user_can( 'moderate_comments' );
			case 'term':
				return current_user_can( 'manage_categories' );
			default:
				return current_user_can( 'manage_options' );
		}
	}
}
