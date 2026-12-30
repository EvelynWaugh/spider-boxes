<?php
/**
 * Admin pages.
 *
 * @package SpiderBoxes\Admin
 */

declare(strict_types=1);

namespace SpiderBoxes\Admin;

class AdminPages {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'init_admin_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
	}

	public function add_admin_menu(): void {
		add_menu_page(
			__( 'Spider Boxes', 'spider-boxes' ),
			__( 'Spider Boxes', 'spider-boxes' ),
			'manage_options',
			'spider-boxes',
			array( $this, 'render_main_page' ),
			'dashicons-layout',
			30
		);

		if ( class_exists( 'WooCommerce' ) && spider_boxes()->reviews_enabled() ) {
			add_submenu_page(
				'spider-boxes',
				__( 'Product Reviews', 'spider-boxes' ),
				__( 'Product Reviews', 'spider-boxes' ),
				'manage_options',
				'spider-boxes-reviews',
				array( $this, 'render_reviews_page' )
			);
		}

		add_submenu_page(
			'spider-boxes',
			__( 'Settings', 'spider-boxes' ),
			__( 'Settings', 'spider-boxes' ),
			'manage_options',
			'spider-boxes-settings',
			array( $this, 'render_settings_page' )
		);

		do_action( 'spider_boxes_admin_menu' );
	}

	public function init_admin_settings(): void {
		register_setting( 'spider_boxes_settings', 'spider_boxes_options' );

		add_settings_section(
			'spider_boxes_general',
			__( 'General Settings', 'spider-boxes' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Configure storage and WooCommerce review tools.', 'spider-boxes' ) . '</p>';
			},
			'spider_boxes_settings'
		);

		add_settings_field(
			'enable_reviews_management',
			__( 'Enable Reviews Management', 'spider-boxes' ),
			array( $this, 'render_checkbox_field' ),
			'spider_boxes_settings',
			'spider_boxes_general',
			array(
				'name'        => 'enable_reviews_management',
				'description' => __( 'Enable WooCommerce reviews management features.', 'spider-boxes' ),
			)
		);

		add_settings_field(
			'custom_field_storage',
			__( 'Custom Field Storage', 'spider-boxes' ),
			array( $this, 'render_select_field' ),
			'spider_boxes_settings',
			'spider_boxes_general',
			array(
				'name'        => 'custom_field_storage',
				'options'     => array(
					'wp_meta'      => __( 'WordPress Meta Tables', 'spider-boxes' ),
					'custom_table' => __( 'Custom Database Table', 'spider-boxes' ),
				),
				'description' => __( 'Choose how custom field data is stored.', 'spider-boxes' ),
			)
		);
	}

	public function enqueue_admin_scripts( string $hook_suffix ): void {
		if ( ! str_contains( $hook_suffix, 'spider-boxes' ) && ! str_contains( $hook_suffix, 'wc-reviews' ) ) {
			return;
		}

		wp_enqueue_media();

		$script_asset_path = SPIDER_BOXES_PLUGIN_DIR . 'assets/dist/admin.asset.php';
		$script_asset      = file_exists( $script_asset_path ) ? require $script_asset_path : array(
			'dependencies' => array(),
			'version'      => SPIDER_BOXES_VERSION,
		);

		wp_enqueue_script(
			'spider-boxes-admin',
			SPIDER_BOXES_PLUGIN_URL . 'assets/dist/admin.js',
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);
		add_filter( 'script_loader_tag', array( $this, 'add_module_to_script' ), 10, 3 );

		wp_enqueue_style(
			'spider-boxes-admin',
			SPIDER_BOXES_PLUGIN_URL . 'assets/dist/admin.css',
			array(),
			$script_asset['version']
		);

		wp_localize_script(
			'spider-boxes-admin',
			'spiderBoxesAdmin',
			array(
				'restUrl'   => rest_url( 'spider-boxes/v1' ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'pluginUrl' => SPIDER_BOXES_PLUGIN_URL,
			)
		);
	}

	public function add_module_to_script( string $tag, string $handle, string $src ): string {
		if ( 'spider-boxes-admin' === $handle || 'spider-boxes-frontend' === $handle ) {
			$tag = str_replace( '<script ', '<script type="module" ', $tag );
		}

		return $tag;
	}

	public function render_main_page(): void {
		echo '<div class="wrap spider-boxes-wrap"><div id="spider-boxes-main-app"></div></div>';
	}

	public function render_reviews_page(): void {
		echo '<div class="wrap spider-boxes-wrap"><div id="spider-boxes-reviews-app"></div></div>';
	}

	public function render_settings_page(): void {
		echo '<div class="wrap"><h1>' . esc_html( get_admin_page_title() ) . '</h1><form method="post" action="options.php">';
		settings_fields( 'spider_boxes_settings' );
		do_settings_sections( 'spider_boxes_settings' );
		submit_button();
		echo '</form></div>';
	}

	/**
	 * @param array<string, mixed> $args Field args.
	 */
	public function render_checkbox_field( array $args ): void {
		$options = get_option( 'spider_boxes_options', array() );
		$value   = is_array( $options ) && isset( $options[ $args['name'] ] ) ? $options[ $args['name'] ] : '';
		printf(
			'<input type="checkbox" id="%1$s" name="spider_boxes_options[%1$s]" value="1" %2$s />',
			esc_attr( (string) $args['name'] ),
			checked( $value, '1', false )
		);
		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( (string) $args['description'] ) . '</p>';
		}
	}

	/**
	 * @param array<string, mixed> $args Field args.
	 */
	public function render_select_field( array $args ): void {
		$options = get_option( 'spider_boxes_options', array() );
		$value   = is_array( $options ) && isset( $options[ $args['name'] ] ) ? (string) $options[ $args['name'] ] : 'wp_meta';
		printf( '<select id="%1$s" name="spider_boxes_options[%1$s]">', esc_attr( (string) $args['name'] ) );
		foreach ( (array) $args['options'] as $option_value => $option_label ) {
			printf(
				'<option value="%s" %s>%s</option>',
				esc_attr( (string) $option_value ),
				selected( $value, (string) $option_value, false ),
				esc_html( (string) $option_label )
			);
		}
		echo '</select>';
		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( (string) $args['description'] ) . '</p>';
		}
	}
}
