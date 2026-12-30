<?php
/**
 * Registers and saves Spider Boxes sections on WordPress screens.
 *
 * @package SpiderBoxes\MetaBox
 */

declare(strict_types=1);

namespace SpiderBoxes\MetaBox;

use SpiderBoxes\Core\ComponentFactory;
use SpiderBoxes\Core\FieldFactory;
use SpiderBoxes\Core\SectionRegistry;
use SpiderBoxes\Core\TreeService;
use SpiderBoxes\Database\DatabaseManager;
use SpiderBoxes\Database\Repositories\SectionRepository;
use SpiderBoxes\Sections\FormType;
use SpiderBoxes\Sections\SectionType;
use SpiderBoxes\Storage\StorageManager;

class MetaBoxManager {

	public function __construct(
		private TreeService $tree_service,
		private FieldFactory $field_factory,
		private ComponentFactory $component_factory,
		private SectionRegistry $section_registry,
		private StorageManager $storage
	) {
		add_action( 'add_meta_boxes', array( $this, 'register_post_boxes' ), 10, 2 );
		add_action( 'save_post', array( $this, 'save_post' ), 10, 2 );
		add_action( 'admin_init', array( $this, 'register_term_hooks' ) );
		add_action( 'show_user_profile', array( $this, 'render_user_fields' ) );
		add_action( 'edit_user_profile', array( $this, 'render_user_fields' ) );
		add_action( 'personal_options_update', array( $this, 'save_user' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_user' ) );
		add_action( 'add_meta_boxes_comment', array( $this, 'register_comment_box' ) );
		add_action( 'edit_comment', array( $this, 'save_comment' ) );
		add_action( 'admin_menu', array( $this, 'register_settings_screen' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ) );
	}

	public function register_post_boxes( string $post_type, \WP_Post $post ): void {
		foreach ( $this->sections_for( 'post', $post_type ) as $section ) {
			add_meta_box(
				'spider_boxes_' . $section['slug'],
				(string) $section['title'],
				function () use ( $section, $post ): void {
					$this->render_section( $section, (int) $post->ID, 'post' );
				},
				$post_type,
				'normal',
				(string) ( $section['priority'] ?? 'default' )
			);
		}
	}

	public function save_post( int $post_id, \WP_Post $post ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! $this->verify_nonce() || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$this->save_sections( $this->sections_for( 'post', $post->post_type ), $post_id, 'post' );
	}

	public function register_term_hooks(): void {
		$taxonomies = get_taxonomies( array(), 'names' );
		foreach ( $taxonomies as $taxonomy ) {
			add_action( $taxonomy . '_edit_form_fields', array( $this, 'render_term_fields' ) );
			add_action( $taxonomy . '_add_form_fields', array( $this, 'render_term_add_fields' ) );
			add_action( 'edited_' . $taxonomy, array( $this, 'save_term' ) );
			add_action( 'created_' . $taxonomy, array( $this, 'save_term' ) );
		}
	}

	public function render_term_fields( \WP_Term $term ): void {
		foreach ( $this->sections_for( 'term', $term->taxonomy ) as $section ) {
			echo '<tr class="form-field"><th colspan="2">';
			echo '<h3>' . esc_html( (string) $section['title'] ) . '</h3>';
			$this->render_section( $section, (int) $term->term_id, 'term' );
			echo '</th></tr>';
		}
	}

	public function render_term_add_fields( string $taxonomy ): void {
		foreach ( $this->sections_for( 'term', $taxonomy ) as $section ) {
			echo '<div class="form-field">';
			echo '<h3>' . esc_html( (string) $section['title'] ) . '</h3>';
			$this->render_section( $section, 0, 'term' );
			echo '</div>';
		}
	}

	public function save_term( int $term_id ): void {
		if ( ! $this->verify_nonce() || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		$term = get_term( $term_id );
		if ( ! $term instanceof \WP_Term ) {
			return;
		}
		$this->save_sections( $this->sections_for( 'term', $term->taxonomy ), $term_id, 'term' );
	}

	public function render_user_fields( \WP_User $user ): void {
		foreach ( $this->sections_for( 'user', 'user' ) as $section ) {
			echo '<h2>' . esc_html( (string) $section['title'] ) . '</h2>';
			$this->render_section( $section, (int) $user->ID, 'user' );
		}
	}

	public function save_user( int $user_id ): void {
		if ( ! $this->verify_nonce() || ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}
		$this->save_sections( $this->sections_for( 'user', 'user' ), $user_id, 'user' );
	}

	public function register_comment_box(): void {
		foreach ( $this->sections_for( 'comment', 'comment' ) as $section ) {
			add_meta_box(
				'spider_boxes_' . $section['slug'],
				(string) $section['title'],
				function ( \WP_Comment $comment ) use ( $section ): void {
					$this->render_section( $section, (int) $comment->comment_ID, 'comment' );
				},
				'comment',
				'normal',
				'default'
			);
		}
	}

	public function save_comment( int $comment_id ): void {
		if ( ! $this->verify_nonce() || ! current_user_can( 'edit_comment', $comment_id ) ) {
			return;
		}
		$this->save_sections( $this->sections_for( 'comment', 'comment' ), $comment_id, 'comment' );
	}

	public function register_settings_screen(): void {
		$sections = $this->sections_for( 'settings', 'settings' );
		if ( array() === $sections ) {
			return;
		}

		add_submenu_page(
			'spider-boxes',
			__( 'Section Settings', 'spider-boxes' ),
			__( 'Section Settings', 'spider-boxes' ),
			'manage_options',
			'spider-boxes-section-settings',
			array( $this, 'render_settings_screen' )
		);
	}

	public function render_settings_screen(): void {
		if ( isset( $_POST['spider_boxes_nonce'] ) && $this->verify_nonce() && current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$this->save_sections( $this->sections_for( 'settings', 'settings' ), 0, 'settings' );
			echo '<div class="updated"><p>' . esc_html__( 'Settings saved.', 'spider-boxes' ) . '</p></div>';
		}

		echo '<div class="wrap"><h1>' . esc_html__( 'Section Settings', 'spider-boxes' ) . '</h1>';
		echo '<form method="post">';
		wp_nonce_field( 'spider_boxes_save', 'spider_boxes_nonce' );
		foreach ( $this->sections_for( 'settings', 'settings' ) as $section ) {
			echo '<h2>' . esc_html( (string) $section['title'] ) . '</h2>';
			$this->render_section( $section, 0, 'settings', false );
		}
		submit_button();
		echo '</form></div>';
	}

	public function enqueue_assets( string $hook ): void {
		$screens = array( 'post.php', 'post-new.php', 'term.php', 'edit-tags.php', 'profile.php', 'user-edit.php', 'comment.php', 'spider-boxes_page_spider-boxes-section-settings' );
		$load    = in_array( $hook, $screens, true ) || str_contains( $hook, 'spider-boxes' );
		if ( ! $load ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'spider-boxes-admin', SPIDER_BOXES_PLUGIN_URL . 'assets/dist/admin.css', array(), SPIDER_BOXES_VERSION );
		wp_enqueue_script( 'spider-boxes-metabox', SPIDER_BOXES_PLUGIN_URL . 'assets/js/metabox.js', array( 'jquery' ), SPIDER_BOXES_VERSION, true );
	}

	public function enqueue_frontend(): void {
		if ( ! $this->page_has_fields() ) {
			return;
		}

		wp_enqueue_style( 'spider-boxes-frontend', SPIDER_BOXES_PLUGIN_URL . 'assets/dist/frontend.css', array(), SPIDER_BOXES_VERSION );
		wp_enqueue_script( 'spider-boxes-frontend', SPIDER_BOXES_PLUGIN_URL . 'assets/dist/frontend.js', array(), SPIDER_BOXES_VERSION, true );
	}

	/**
	 * @param array<string, mixed> $section Section row.
	 */
	private function render_section( array $section, int $object_id, string $object_type, bool $nonce = true ): void {
		$tree   = $this->tree_service->build_tree( $section );
		$values = $this->load_values( $tree, $object_id, $object_type );
		$type   = (string) ( $section['type'] ?? 'section' );
		$class  = $this->section_registry->get_section_type( $type );
		$renderer_class = is_array( $class ) ? (string) ( $class['class_name'] ?? SectionType::class ) : SectionType::class;
		if ( ! class_exists( $renderer_class ) ) {
			$renderer_class = 'form' === $type ? FormType::class : SectionType::class;
		}

		$renderer = new $renderer_class( $tree, $this->field_factory, $this->component_factory );
		if ( $nonce ) {
			wp_nonce_field( 'spider_boxes_save', 'spider_boxes_nonce' );
		}
		echo $renderer->render( $values ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * @param array<int, array<string, mixed>> $sections Sections.
	 */
	private function save_sections( array $sections, int $object_id, string $object_type ): void {
		$posted = isset( $_POST['spider_boxes'] ) && is_array( $_POST['spider_boxes'] ) ? wp_unslash( $_POST['spider_boxes'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing

		foreach ( $sections as $section ) {
			$tree     = $this->tree_service->build_tree( $section );
			$type     = (string) ( $section['type'] ?? 'section' );
			$renderer = new SectionType( $tree, $this->field_factory, $this->component_factory );
			if ( 'form' === $type ) {
				$renderer = new FormType( $tree, $this->field_factory, $this->component_factory );
			}
			$clean = $renderer->sanitize( $posted );
			foreach ( $clean as $slug => $value ) {
				$this->storage->set( $object_id, $object_type, (string) $slug, $value, (string) ( $section['context'] ?? 'default' ) );
			}
		}
	}

	/**
	 * @param array<string, mixed> $tree Section tree.
	 * @return array<string, mixed>
	 */
	private function load_values( array $tree, int $object_id, string $object_type ): array {
		$values = array();
		foreach ( $this->tree_service->collect_fields( $tree ) as $field ) {
			$slug = (string) ( $field['slug'] ?? $field['id'] ?? '' );
			if ( '' === $slug ) {
				continue;
			}
			$values[ $slug ] = $this->storage->get( $object_id, $object_type, $slug, (string) ( $tree['context'] ?? 'default' ) );
		}

		return $values;
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function sections_for( string $context, string $screen ): array {
		$repo = DatabaseManager::get_repository( 'section' );
		assert( $repo instanceof SectionRepository );

		$db = $repo->all(
			array(
				'is_active' => 1,
				'_order_by' => 'sort_order',
			)
		)->filter(
			static function ( array $section ) use ( $context, $screen ): bool {
				$section_context = (string) ( $section['context'] ?? '' );
				$section_screen  = (string) ( $section['screen'] ?? '' );
				$context_ok      = '' === $section_context || $section_context === $context || ( 'post' === $context && in_array( $section_context, array( 'post', 'page', 'product', 'default' ), true ) );
				$screen_ok       = '' === $section_screen || $section_screen === $screen || ( 'user' === $screen && 'user' === $section_screen );
				return $context_ok && $screen_ok;
			}
		)->values()->all();

		$registry = array();
		foreach ( $this->section_registry->get_sections( $context, $screen ) as $id => $section ) {
			$registry[] = array_merge( $section, array( 'slug' => $id, 'id' => $section['id'] ?? 0 ) );
		}

		return array_merge( $db, $registry );
	}

	private function verify_nonce(): bool {
		$nonce = isset( $_POST['spider_boxes_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['spider_boxes_nonce'] ) ) : '';
		return (bool) wp_verify_nonce( $nonce, 'spider_boxes_save' );
	}

	private function page_has_fields(): bool {
		return false;
	}
}
