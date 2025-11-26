<?php
/**
 * Example Metabox
 *
 * Demonstrates how to create metaboxes using PHP Registry approach
 * with sections, components, and fields.
 *
 * @package SpiderBoxes\Admin
 */

namespace SpiderBoxes\Admin;

use SpiderBoxes\Core\FieldRegistry;
use SpiderBoxes\Core\ComponentRegistry;
use SpiderBoxes\Core\SectionRegistry;

/**
 * Example Metabox Class
 *
 * Demonstrates the PHP Registry approach (developer-created, no database)
 * with complete examples of sections, various components, and field types.
 */
class ExampleMetabox {

	/**
	 * Field Registry
	 *
	 * @var FieldRegistry
	 */
	protected $field_registry;

	/**
	 * Component Registry
	 *
	 * @var ComponentRegistry
	 */
	protected $component_registry;

	/**
	 * Section Registry
	 *
	 * @var SectionRegistry
	 */
	protected $section_registry;

	/**
	 * Constructor
	 *
	 * @param FieldRegistry     $field_registry     Field registry instance.
	 * @param ComponentRegistry $component_registry Component registry instance.
	 * @param SectionRegistry   $section_registry   Section registry instance.
	 */
	public function __construct(
		FieldRegistry $field_registry,
		ComponentRegistry $component_registry,
		SectionRegistry $section_registry
	) {
		$this->field_registry     = $field_registry;
		$this->component_registry = $component_registry;
		$this->section_registry   = $section_registry;

		// Check if example metabox is enabled in settings
		$options = get_option( 'spider_boxes_options', array() );
		$enabled = isset( $options['enable_example_metabox'] ) && '1' === $options['enable_example_metabox'];

		if ( $enabled ) {
			// Register structure immediately (for REST API access)
			$this->register_section();
			$this->register_components();
			$this->register_fields();

			// Add WordPress metabox for post edit screen
			add_action( 'add_meta_boxes', array( $this, 'register_metabox' ) );
			add_action( 'save_post', array( $this, 'save_metabox' ), 10, 2 );
		}
	}

	/**
	 * Register the example metabox
	 */
	public function register_metabox() {
		// Register the main section
		$this->register_section();

		// Register components (with parent = 'example_section')
		$this->register_components();

		// Register fields
		$this->register_fields();

		// Add the WordPress metabox (for PHP-rendered version in post edit screen)
		add_meta_box(
			'spider_boxes_example',
			__( 'Spider Boxes Example', 'spider-boxes' ),
			array( $this, 'render_metabox' ),
			'post',
			'normal',
			'high'
		);

		/**
		 * Allow developers to hook after example metabox registration
		 *
		 * @param ExampleMetabox $this The example metabox instance.
		 */
		do_action( 'spider_boxes_after_example_metabox_registration', $this );
	}

	/**
	 * Register the main section
	 */
	protected function register_section() {
		$this->section_registry->register_section(
			'example_section',
			array(
				'type'        => 'section',
				'title'       => __( 'Post Details & Settings', 'spider-boxes' ),
				'description' => __( 'Comprehensive example of sections, components, and fields', 'spider-boxes' ),
				'context'     => 'post',
				'screen'      => 'post',
				'priority'    => 10,
			)
		);
	}

	/**
	 * Register components (tabs, accordion, rows, columns)
	 */
	protected function register_components() {
		// Register Tabs Component
		$this->component_registry->register_component(
			'example_tabs',
			array(
				'type'        => 'tabs',
				'parent'      => 'example_section',
				'title'       => __( 'Post Information', 'spider-boxes' ),
				'description' => __( 'Tabbed organization of post metadata', 'spider-boxes' ),
				'context'     => 'post',
				'order'       => 1,
			)
		);

		// Register individual tab components
		$this->component_registry->register_component(
			'general_tab',
			array(
				'type'    => 'tab',
				'parent'  => 'example_tabs',
				'title'   => __( 'General', 'spider-boxes' ),
				'context' => 'post',
				'order'   => 1,
			)
		);

		$this->component_registry->register_component(
			'seo_tab',
			array(
				'type'    => 'tab',
				'parent'  => 'example_tabs',
				'title'   => __( 'SEO', 'spider-boxes' ),
				'context' => 'post',
				'order'   => 2,
			)
		);

		$this->component_registry->register_component(
			'advanced_tab',
			array(
				'type'    => 'tab',
				'parent'  => 'example_tabs',
				'title'   => __( 'Advanced', 'spider-boxes' ),
				'context' => 'post',
				'order'   => 3,
			)
		);

		// Register Row Component for SEO tab (2-column layout)
		$this->component_registry->register_component(
			'seo_row',
			array(
				'type'        => 'row',
				'parent'      => 'seo_tab',
				'title'       => __( 'SEO Layout Row', 'spider-boxes' ),
				'description' => __( 'Two-column layout for SEO fields', 'spider-boxes' ),
				'context'     => 'post',
			)
		);

		// Register Column 1 in SEO row
		$this->component_registry->register_component(
			'seo_col_1',
			array(
				'type'    => 'column',
				'parent'  => 'seo_row',
				'title'   => __( 'SEO Column 1', 'spider-boxes' ),
				'context' => 'post',
				'width'   => '50%',
			)
		);

		// Register Column 2 in SEO row
		$this->component_registry->register_component(
			'seo_col_2',
			array(
				'type'    => 'column',
				'parent'  => 'seo_row',
				'title'   => __( 'SEO Column 2', 'spider-boxes' ),
				'context' => 'post',
				'width'   => '50%',
			)
		);

		// Register Accordion Component in Advanced tab
		$this->component_registry->register_component(
			'advanced_accordion',
			array(
				'type'        => 'accordion',
				'parent'      => 'advanced_tab',
				'title'       => __( 'Advanced Options', 'spider-boxes' ),
				'description' => __( 'Collapsible advanced settings', 'spider-boxes' ),
				'context'     => 'post',
			)
		);

		// Register Accordion Panes
		$this->component_registry->register_component(
			'visibility_pane',
			array(
				'type'    => 'pane',
				'parent'  => 'advanced_accordion',
				'title'   => __( 'Visibility Settings', 'spider-boxes' ),
				'context' => 'post',
			)
		);

		$this->component_registry->register_component(
			'layout_pane',
			array(
				'type'    => 'pane',
				'parent'  => 'advanced_accordion',
				'title'   => __( 'Layout Settings', 'spider-boxes' ),
				'context' => 'post',
			)
		);
	}

	/**
	 * Register fields in components
	 */
	protected function register_fields() {
		// === General Tab Fields ===
		$this->field_registry->register_field(
			'example_subtitle',
			array(
				'type'        => 'text',
				'parent'      => 'general_tab',
				'title'       => __( 'Post Subtitle', 'spider-boxes' ),
				'description' => __( 'Add a subtitle to your post', 'spider-boxes' ),
				'context'     => 'post',
				'placeholder' => __( 'Enter subtitle...', 'spider-boxes' ),
				'default'     => '',
			)
		);

		$this->field_registry->register_field(
			'example_custom_excerpt',
			array(
				'type'        => 'textarea',
				'parent'      => 'general_tab',
				'title'       => __( 'Custom Excerpt', 'spider-boxes' ),
				'description' => __( 'Override the default excerpt', 'spider-boxes' ),
				'context'     => 'post',
				'placeholder' => __( 'Enter custom excerpt...', 'spider-boxes' ),
				'rows'        => 4,
				'default'     => '',
			)
		);

		$this->field_registry->register_field(
			'example_category',
			array(
				'type'        => 'select',
				'parent'      => 'general_tab',
				'title'       => __( 'Featured Category', 'spider-boxes' ),
				'description' => __( 'Select a featured category for this post', 'spider-boxes' ),
				'context'     => 'post',
				'placeholder' => __( 'Select a category...', 'spider-boxes' ),
				'options'     => array(
					'news'       => __( 'News', 'spider-boxes' ),
					'tutorials'  => __( 'Tutorials', 'spider-boxes' ),
					'reviews'    => __( 'Reviews', 'spider-boxes' ),
					'interviews' => __( 'Interviews', 'spider-boxes' ),
				),
				'default'     => '',
			)
		);

		$this->field_registry->register_field(
			'example_featured_image',
			array(
				'type'        => 'media',
				'parent'      => 'general_tab',
				'title'       => __( 'Secondary Featured Image', 'spider-boxes' ),
				'description' => __( 'Upload an additional featured image', 'spider-boxes' ),
				'context'     => 'post',
				'media_type'  => 'image',
				'button_text' => __( 'Select Image', 'spider-boxes' ),
				'default'     => '',
			)
		);

		$this->field_registry->register_field(
			'example_reading_time',
			array(
				'type'        => 'range',
				'parent'      => 'general_tab',
				'title'       => __( 'Reading Time (minutes)', 'spider-boxes' ),
				'description' => __( 'Estimated reading time for this post', 'spider-boxes' ),
				'context'     => 'post',
				'min'         => 1,
				'max'         => 60,
				'step'        => 1,
				'default'     => 5,
			)
		);

		// === SEO Tab Fields (in columns) ===
		$this->field_registry->register_field(
			'example_meta_title',
			array(
				'type'        => 'text',
				'parent'      => 'seo_col_1',
				'title'       => __( 'Meta Title', 'spider-boxes' ),
				'description' => __( 'SEO meta title (60 characters max)', 'spider-boxes' ),
				'context'     => 'post',
				'placeholder' => __( 'Enter SEO title...', 'spider-boxes' ),
				'maxlength'   => 60,
				'default'     => '',
			)
		);

		$this->field_registry->register_field(
			'example_meta_description',
			array(
				'type'        => 'textarea',
				'parent'      => 'seo_col_2',
				'title'       => __( 'Meta Description', 'spider-boxes' ),
				'description' => __( 'SEO meta description (160 characters max)', 'spider-boxes' ),
				'context'     => 'post',
				'placeholder' => __( 'Enter SEO description...', 'spider-boxes' ),
				'rows'        => 3,
				'maxlength'   => 160,
				'default'     => '',
			)
		);

		$this->field_registry->register_field(
			'example_focus_keywords',
			array(
				'type'        => 'repeater',
				'parent'      => 'seo_tab',
				'title'       => __( 'Focus Keywords', 'spider-boxes' ),
				'description' => __( 'Add focus keywords for this post', 'spider-boxes' ),
				'context'     => 'post',
				'fields'      => array(
					array(
						'type'        => 'text',
						'name'        => 'keyword',
						'title'       => __( 'Keyword', 'spider-boxes' ),
						'placeholder' => __( 'Enter keyword...', 'spider-boxes' ),
					),
					array(
						'type'    => 'select',
						'name'    => 'priority',
						'title'   => __( 'Priority', 'spider-boxes' ),
						'options' => array(
							'high'   => __( 'High', 'spider-boxes' ),
							'medium' => __( 'Medium', 'spider-boxes' ),
							'low'    => __( 'Low', 'spider-boxes' ),
						),
						'default' => 'medium',
					),
				),
				'min'         => 0,
				'max'         => 5,
				'default'     => array(),
			)
		);

		// === Advanced Tab Fields (in accordion panes) ===
		$this->field_registry->register_field(
			'example_featured_post',
			array(
				'type'        => 'switcher',
				'parent'      => 'visibility_pane',
				'title'       => __( 'Featured Post', 'spider-boxes' ),
				'description' => __( 'Mark this post as featured', 'spider-boxes' ),
				'context'     => 'post',
				'label_on'    => __( 'Featured', 'spider-boxes' ),
				'label_off'   => __( 'Normal', 'spider-boxes' ),
				'default'     => false,
			)
		);

		$this->field_registry->register_field(
			'example_hide_title',
			array(
				'type'        => 'checkbox',
				'parent'      => 'visibility_pane',
				'title'       => __( 'Hide Post Title', 'spider-boxes' ),
				'description' => __( 'Hide the post title on the frontend', 'spider-boxes' ),
				'context'     => 'post',
				'default'     => false,
			)
		);

		$this->field_registry->register_field(
			'example_publish_date',
			array(
				'type'        => 'datetime',
				'parent'      => 'visibility_pane',
				'title'       => __( 'Custom Publish Date', 'spider-boxes' ),
				'description' => __( 'Set a custom publish date for display', 'spider-boxes' ),
				'context'     => 'post',
				'format'      => 'Y-m-d H:i:s',
				'enable_time' => true,
				'default'     => null,
			)
		);

		$this->field_registry->register_field(
			'example_layout_style',
			array(
				'type'        => 'radio',
				'parent'      => 'layout_pane',
				'title'       => __( 'Layout Style', 'spider-boxes' ),
				'description' => __( 'Choose the layout style for this post', 'spider-boxes' ),
				'context'     => 'post',
				'options'     => array(
					'default'   => __( 'Default Layout', 'spider-boxes' ),
					'wide'      => __( 'Wide Layout', 'spider-boxes' ),
					'fullwidth' => __( 'Full Width', 'spider-boxes' ),
					'sidebar'   => __( 'With Sidebar', 'spider-boxes' ),
				),
				'default'     => 'default',
			)
		);

		$this->field_registry->register_field(
			'example_custom_css',
			array(
				'type'          => 'wysiwyg',
				'parent'        => 'layout_pane',
				'title'         => __( 'Custom CSS', 'spider-boxes' ),
				'description'   => __( 'Add custom CSS for this post', 'spider-boxes' ),
				'context'       => 'post',
				'rows'          => 10,
				'media_buttons' => false,
				'default'       => '',
			)
		);
	}

	/**
	 * Render the metabox
	 *
	 * @param \WP_Post $post The post object.
	 */
	public function render_metabox( $post ) {
		// Add nonce for security
		wp_nonce_field( 'spider_boxes_example_metabox', 'spider_boxes_example_nonce' );

		echo '<div class="spider-boxes-example-metabox">';
		echo '<p>' . esc_html__( 'This is an example metabox demonstrating the PHP Registry approach with sections, components, and various field types.', 'spider-boxes' ) . '</p>';

		// Render tabs component (section rendering moved inside)
		$this->render_tabs_component( $post );

		echo '</div>';

		/**
		 * Allow developers to add content after the example metabox
		 *
		 * @param \WP_Post       $post The post object.
		 * @param ExampleMetabox $this The example metabox instance.
		 */
		do_action( 'spider_boxes_after_example_metabox_render', $post, $this );
	}

	/**
	 * Get registered example metabox fields
	 *
	 * @return \Illuminate\Support\Collection
	 */
	public function get_example_fields() {
		// Ensure fields are registered
		$this->register_section();
		$this->register_components();
		$this->register_fields();

		// Get all fields from registry that belong to this example
		$registry_fields = $this->field_registry->get_fields()->filter(
			function ( $field ) {
				return isset( $field['context'] ) && $field['context'] === 'post' &&
						isset( $field['parent'] ) &&
						in_array(
							$field['parent'],
							array( 'general_tab', 'seo_col_1', 'seo_col_2', 'seo_tab', 'visibility_pane', 'layout_pane' ),
							true
						);
			}
		);

		// Get sections and components for structure
		$sections   = $this->section_registry->get_all_sections();
		$components = $this->component_registry->get_all_components();

		/**
		 * Allow developers to modify example fields
		 *
		 * @param \Illuminate\Support\Collection $registry_fields Registry fields.
		 * @param array                          $sections        Sections configuration.
		 * @param array                          $components      Components configuration.
		 * @param ExampleMetabox                 $this            The ExampleMetabox instance.
		 */
		$registry_fields = apply_filters( 'spider_boxes_example_fields', $registry_fields, $sections, $components, $this );

		return $registry_fields;
	}

	/**
	 * Get example metabox structure (sections, components, fields)
	 *
	 * @return array
	 */
	public function get_example_structure() {
		// Ensure everything is registered
		$this->register_section();
		$this->register_components();
		$this->register_fields();

		$section    = $this->section_registry->get_section( 'example_section' );
		$tabs       = $this->component_registry->get_component( 'example_tabs' );
		$fields     = $this->get_example_fields();
		$components = $this->component_registry->get_all_components();

		return array(
			'section'    => $section,
			'tabs'       => $tabs,
			'components' => $components,
			'fields'     => $fields->toArray(),
		);
	}

	/**
	 * Render tabs component with all fields
	 *
	 * @param \WP_Post $post The post object.
	 */
	protected function render_tabs_component( $post ) {
		// Get section
		$section = $this->section_registry->get_section( 'example_section' );
		if ( $section ) {
			echo '<div class="spider-boxes-section">';
			echo '<h3>' . esc_html( $section['title'] ) . '</h3>';
			if ( ! empty( $section['description'] ) ) {
				echo '<p class="description">' . esc_html( $section['description'] ) . '</p>';
			}
			echo '</div>';
		}

		$tabs_component = $this->component_registry->get_component( 'example_tabs' );
		if ( ! $tabs_component ) {
			return;
		}

		echo '<div class="spider-boxes-tabs">';

		// Tab navigation
		echo '<div class="spider-boxes-tabs-nav">';
		$tabs = isset( $tabs_component['tabs'] ) ? $tabs_component['tabs'] : array();
		foreach ( $tabs as $index => $tab ) {
			$active_class = 0 === $index ? ' active' : '';
			echo '<button type="button" class="spider-boxes-tab-button' . esc_attr( $active_class ) . '" data-tab="' . esc_attr( $tab['id'] ) . '">';
			if ( ! empty( $tab['icon'] ) ) {
				echo '<span class="dashicons ' . esc_attr( $tab['icon'] ) . '"></span> ';
			}
			echo esc_html( $tab['label'] );
			echo '</button>';
		}
		echo '</div>';

		// Tab content
		echo '<div class="spider-boxes-tabs-content">';

		// General Tab
		echo '<div class="spider-boxes-tab-pane active" data-tab="general">';
		$this->render_general_tab_fields( $post );
		echo '</div>';

		// SEO Tab
		echo '<div class="spider-boxes-tab-pane" data-tab="seo">';
		$this->render_seo_tab_fields( $post );
		echo '</div>';

		// Advanced Tab
		echo '<div class="spider-boxes-tab-pane" data-tab="advanced">';
		$this->render_advanced_tab_fields( $post );
		echo '</div>';

		echo '</div>'; // .spider-boxes-tabs-content
		echo '</div>'; // .spider-boxes-tabs
	}

	/**
	 * Render general tab fields
	 *
	 * @param \WP_Post $post The post object.
	 */
	protected function render_general_tab_fields( $post ) {
		$fields = array(
			'example_subtitle',
			'example_custom_excerpt',
			'example_category',
			'example_featured_image',
			'example_reading_time',
		);

		foreach ( $fields as $field_id ) {
			$this->render_field( $field_id, $post );
		}
	}

	/**
	 * Render SEO tab fields (with row/column layout)
	 *
	 * @param \WP_Post $post The post object.
	 */
	protected function render_seo_tab_fields( $post ) {
		echo '<div class="spider-boxes-row">';
		echo '<div class="spider-boxes-column" style="width: 50%; float: left; padding-right: 15px;">';
		$this->render_field( 'example_meta_title', $post );
		echo '</div>';
		echo '<div class="spider-boxes-column" style="width: 50%; float: left; padding-left: 15px;">';
		$this->render_field( 'example_meta_description', $post );
		echo '</div>';
		echo '</div>';
		echo '<div style="clear: both;"></div>';

		$this->render_field( 'example_focus_keywords', $post );
	}

	/**
	 * Render advanced tab fields (with accordion)
	 *
	 * @param \WP_Post $post The post object.
	 */
	protected function render_advanced_tab_fields( $post ) {
		echo '<div class="spider-boxes-accordion">';

		// Visibility Pane
		echo '<div class="spider-boxes-accordion-pane">';
		echo '<h4 class="spider-boxes-accordion-title">' . esc_html__( 'Visibility Settings', 'spider-boxes' ) . '</h4>';
		echo '<div class="spider-boxes-accordion-content">';
		$this->render_field( 'example_featured_post', $post );
		$this->render_field( 'example_hide_title', $post );
		$this->render_field( 'example_publish_date', $post );
		echo '</div>';
		echo '</div>';

		// Layout Pane
		echo '<div class="spider-boxes-accordion-pane">';
		echo '<h4 class="spider-boxes-accordion-title">' . esc_html__( 'Layout Settings', 'spider-boxes' ) . '</h4>';
		echo '<div class="spider-boxes-accordion-content">';
		$this->render_field( 'example_layout_style', $post );
		$this->render_field( 'example_custom_css', $post );
		echo '</div>';
		echo '</div>';

		echo '</div>'; // .spider-boxes-accordion
	}

	/**
	 * Render a single field
	 *
	 * @param string   $field_id Field ID.
	 * @param \WP_Post $post     The post object.
	 */
	protected function render_field( $field_id, $post ) {
		$field = $this->field_registry->get_field( $field_id );
		if ( ! $field ) {
			return;
		}

		$field_name  = 'spider_boxes_' . $field_id;
		$field_value = get_post_meta( $post->ID, $field_name, true );
		$field_type  = isset( $field['type'] ) ? $field['type'] : 'text';

		// Use default if no value
		if ( '' === $field_value && isset( $field['default'] ) ) {
			$field_value = $field['default'];
		}

		echo '<div class="spider-boxes-field spider-boxes-field-' . esc_attr( $field_type ) . '">';
		echo '<label for="' . esc_attr( $field_name ) . '">';
		echo '<strong>' . esc_html( $field['title'] ) . '</strong>';
		echo '</label>';

		if ( ! empty( $field['description'] ) ) {
			echo '<p class="description">' . esc_html( $field['description'] ) . '</p>';
		}

		// Render field based on type
		switch ( $field_type ) {
			case 'text':
				$this->render_text_field( $field_name, $field_value, $field );
				break;
			case 'textarea':
				$this->render_textarea_field( $field_name, $field_value, $field );
				break;
			case 'select':
				$this->render_select_field( $field_name, $field_value, $field );
				break;
			case 'checkbox':
				$this->render_checkbox_field( $field_name, $field_value, $field );
				break;
			case 'radio':
				$this->render_radio_field( $field_name, $field_value, $field );
				break;
			case 'switcher':
				$this->render_switcher_field( $field_name, $field_value, $field );
				break;
			case 'range':
				$this->render_range_field( $field_name, $field_value, $field );
				break;
			case 'datetime':
				$this->render_datetime_field( $field_name, $field_value, $field );
				break;
			case 'media':
				$this->render_media_field( $field_name, $field_value, $field );
				break;
			case 'wysiwyg':
				$this->render_wysiwyg_field( $field_name, $field_value, $field );
				break;
			case 'repeater':
				$this->render_repeater_field( $field_name, $field_value, $field );
				break;
			default:
				echo '<p>' . esc_html__( 'Unknown field type', 'spider-boxes' ) . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Render text field
	 *
	 * @param string $name  Field name.
	 * @param mixed  $value Field value.
	 * @param array  $field Field configuration.
	 */
	protected function render_text_field( $name, $value, $field ) {
		$placeholder = isset( $field['placeholder'] ) ? $field['placeholder'] : '';
		$maxlength   = isset( $field['maxlength'] ) ? $field['maxlength'] : '';

		echo '<input type="text" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '"';
		if ( $maxlength ) {
			echo ' maxlength="' . esc_attr( $maxlength ) . '"';
		}
		echo ' style="width: 100%;" />';
	}

	/**
	 * Render textarea field
	 *
	 * @param string $name  Field name.
	 * @param mixed  $value Field value.
	 * @param array  $field Field configuration.
	 */
	protected function render_textarea_field( $name, $value, $field ) {
		$placeholder = isset( $field['placeholder'] ) ? $field['placeholder'] : '';
		$rows        = isset( $field['rows'] ) ? $field['rows'] : 4;
		$maxlength   = isset( $field['maxlength'] ) ? $field['maxlength'] : '';

		echo '<textarea id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" rows="' . esc_attr( $rows ) . '" placeholder="' . esc_attr( $placeholder ) . '"';
		if ( $maxlength ) {
			echo ' maxlength="' . esc_attr( $maxlength ) . '"';
		}
		echo ' style="width: 100%;">' . esc_textarea( $value ) . '</textarea>';
	}

	/**
	 * Render select field
	 *
	 * @param string $name  Field name.
	 * @param mixed  $value Field value.
	 * @param array  $field Field configuration.
	 */
	protected function render_select_field( $name, $value, $field ) {
		$options = isset( $field['options'] ) ? $field['options'] : array();

		echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" style="width: 100%;">';
		foreach ( $options as $option_value => $option_label ) {
			echo '<option value="' . esc_attr( $option_value ) . '" ' . selected( $value, $option_value, false ) . '>';
			echo esc_html( $option_label );
			echo '</option>';
		}
		echo '</select>';
	}

	/**
	 * Render checkbox field
	 *
	 * @param string $name  Field name.
	 * @param mixed  $value Field value.
	 * @param array  $field Field configuration.
	 */
	protected function render_checkbox_field( $name, $value, $field ) {
		$checked = checked( $value, '1', false );
		echo '<label>';
		echo '<input type="checkbox" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="1" ' . $checked . ' />';
		echo ' ' . esc_html( $field['title'] );
		echo '</label>';
	}

	/**
	 * Render radio field
	 *
	 * @param string $name  Field name.
	 * @param mixed  $value Field value.
	 * @param array  $field Field configuration.
	 */
	protected function render_radio_field( $name, $value, $field ) {
		$options = isset( $field['options'] ) ? $field['options'] : array();

		foreach ( $options as $option_value => $option_label ) {
			$checked = checked( $value, $option_value, false );
			echo '<label style="display: block; margin-bottom: 5px;">';
			echo '<input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $option_value ) . '" ' . $checked . ' />';
			echo ' ' . esc_html( $option_label );
			echo '</label>';
		}
	}

	/**
	 * Render switcher field
	 *
	 * @param string $name  Field name.
	 * @param mixed  $value Field value.
	 * @param array  $field Field configuration.
	 */
	protected function render_switcher_field( $name, $value, $field ) {
		$checked   = checked( $value, '1', false );
		$label_on  = isset( $field['label_on'] ) ? $field['label_on'] : __( 'On', 'spider-boxes' );
		$label_off = isset( $field['label_off'] ) ? $field['label_off'] : __( 'Off', 'spider-boxes' );

		echo '<label class="spider-boxes-switcher">';
		echo '<input type="checkbox" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="1" ' . $checked . ' />';
		echo ' <span class="label-on">' . esc_html( $label_on ) . '</span>';
		echo ' <span class="label-off">' . esc_html( $label_off ) . '</span>';
		echo '</label>';
	}

	/**
	 * Render range field
	 *
	 * @param string $name  Field name.
	 * @param mixed  $value Field value.
	 * @param array  $field Field configuration.
	 */
	protected function render_range_field( $name, $value, $field ) {
		$min  = isset( $field['min'] ) ? $field['min'] : 0;
		$max  = isset( $field['max'] ) ? $field['max'] : 100;
		$step = isset( $field['step'] ) ? $field['step'] : 1;

		echo '<input type="range" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" min="' . esc_attr( $min ) . '" max="' . esc_attr( $max ) . '" step="' . esc_attr( $step ) . '" style="width: 100%;" />';
		echo ' <output for="' . esc_attr( $name ) . '">' . esc_html( $value ) . '</output>';
	}

	/**
	 * Render datetime field
	 *
	 * @param string $name  Field name.
	 * @param mixed  $value Field value.
	 * @param array  $field Field configuration.
	 */
	protected function render_datetime_field( $name, $value, $field ) {
		$enable_time = isset( $field['enable_time'] ) ? $field['enable_time'] : true;
		$type        = $enable_time ? 'datetime-local' : 'date';

		// Convert datetime format if needed
		if ( $value && $enable_time ) {
			$value = str_replace( ' ', 'T', $value );
		}

		echo '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" style="width: 100%;" />';
	}

	/**
	 * Render media field
	 *
	 * @param string $name  Field name.
	 * @param mixed  $value Field value.
	 * @param array  $field Field configuration.
	 */
	protected function render_media_field( $name, $value, $field ) {
		$button_text = isset( $field['button_text'] ) ? $field['button_text'] : __( 'Select Media', 'spider-boxes' );

		echo '<div class="spider-boxes-media-field">';
		echo '<input type="hidden" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';

		if ( $value ) {
			$image_url = wp_get_attachment_url( $value );
			echo '<img src="' . esc_url( $image_url ) . '" style="max-width: 150px; display: block; margin-bottom: 10px;" />';
		}

		echo '<button type="button" class="button spider-boxes-upload-media">' . esc_html( $button_text ) . '</button> ';
		echo '<button type="button" class="button spider-boxes-remove-media"' . ( ! $value ? ' style="display: none;"' : '' ) . '>' . esc_html__( 'Remove', 'spider-boxes' ) . '</button>';
		echo '</div>';
	}

	/**
	 * Render WYSIWYG field
	 *
	 * @param string $name  Field name.
	 * @param mixed  $value Field value.
	 * @param array  $field Field configuration.
	 */
	protected function render_wysiwyg_field( $name, $value, $field ) {
		$settings = array(
			'textarea_name' => $name,
			'textarea_rows' => isset( $field['rows'] ) ? $field['rows'] : 10,
			'media_buttons' => isset( $field['media_buttons'] ) ? $field['media_buttons'] : true,
		);

		wp_editor( $value, $name, $settings );
	}

	/**
	 * Render repeater field
	 *
	 * @param string $name  Field name.
	 * @param mixed  $value Field value.
	 * @param array  $field Field configuration.
	 */
	protected function render_repeater_field( $name, $value, $field ) {
		$fields = isset( $field['fields'] ) ? $field['fields'] : array();
		$min    = isset( $field['min'] ) ? $field['min'] : 0;
		$max    = isset( $field['max'] ) ? $field['max'] : 10;

		if ( ! is_array( $value ) ) {
			$value = array();
		}

		echo '<div class="spider-boxes-repeater" data-min="' . esc_attr( $min ) . '" data-max="' . esc_attr( $max ) . '">';

		foreach ( $value as $index => $row ) {
			echo '<div class="spider-boxes-repeater-row" style="border: 1px solid #ddd; padding: 10px; margin-bottom: 10px;">';
			foreach ( $fields as $sub_field ) {
				$sub_name  = $name . '[' . $index . '][' . $sub_field['name'] . ']';
				$sub_value = isset( $row[ $sub_field['name'] ] ) ? $row[ $sub_field['name'] ] : '';

				echo '<div style="margin-bottom: 10px;">';
				echo '<label><strong>' . esc_html( $sub_field['title'] ) . '</strong></label><br>';

				if ( 'select' === $sub_field['type'] ) {
					echo '<select name="' . esc_attr( $sub_name ) . '" style="width: 100%;">';
					foreach ( $sub_field['options'] as $opt_value => $opt_label ) {
						echo '<option value="' . esc_attr( $opt_value ) . '" ' . selected( $sub_value, $opt_value, false ) . '>' . esc_html( $opt_label ) . '</option>';
					}
					echo '</select>';
				} else {
					$placeholder = isset( $sub_field['placeholder'] ) ? $sub_field['placeholder'] : '';
					echo '<input type="text" name="' . esc_attr( $sub_name ) . '" value="' . esc_attr( $sub_value ) . '" placeholder="' . esc_attr( $placeholder ) . '" style="width: 100%;" />';
				}
				echo '</div>';
			}
			echo '<button type="button" class="button spider-boxes-remove-row">' . esc_html__( 'Remove', 'spider-boxes' ) . '</button>';
			echo '</div>';
		}

		echo '<button type="button" class="button spider-boxes-add-row">' . esc_html__( 'Add Row', 'spider-boxes' ) . '</button>';
		echo '</div>';
	}

	/**
	 * Save metabox data
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 */
	public function save_metabox( $post_id, $post ) {
		// Security checks
		if ( ! isset( $_POST['spider_boxes_example_nonce'] ) || ! wp_verify_nonce( $_POST['spider_boxes_example_nonce'], 'spider_boxes_example_metabox' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( 'post' !== $post->post_type ) {
			return;
		}

		// Save all registered fields
		$all_fields = $this->field_registry->get_all_fields();
		foreach ( $all_fields as $field_id => $field ) {
			if ( 'post' !== $field['context'] ) {
				continue;
			}

			$field_name = 'spider_boxes_' . $field_id;

			if ( isset( $_POST[ $field_name ] ) ) {
				$value = $_POST[ $field_name ];

				// Sanitize based on field type
				$field_type = isset( $field['type'] ) ? $field['type'] : 'text';
				switch ( $field_type ) {
					case 'textarea':
					case 'wysiwyg':
						$value = wp_kses_post( $value );
						break;
					case 'checkbox':
					case 'switcher':
						$value = '1' === $value ? '1' : '0';
						break;
					case 'repeater':
						$value = is_array( $value ) ? $value : array();
						break;
					default:
						$value = sanitize_text_field( $value );
				}

				update_post_meta( $post_id, $field_name, $value );
			} else {
				// For checkboxes/switchers, if not set, save as unchecked
				$field_type = isset( $field['type'] ) ? $field['type'] : 'text';
				if ( in_array( $field_type, array( 'checkbox', 'switcher' ), true ) ) {
					update_post_meta( $post_id, $field_name, '0' );
				}
			}
		}

		/**
		 * Allow developers to save additional data
		 *
		 * @param int            $post_id Post ID.
		 * @param \WP_Post       $post    Post object.
		 * @param ExampleMetabox $this    The example metabox instance.
		 */
		do_action( 'spider_boxes_save_example_metabox', $post_id, $post, $this );
	}
}
