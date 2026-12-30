<?php
/**
 * Main plugin class.
 *
 * @package SpiderBoxes
 */

declare(strict_types=1);

namespace SpiderBoxes;

use DI\Container;
use DI\ContainerBuilder;
use SpiderBoxes\Admin\AdminPages;
use SpiderBoxes\API\RestRoutes;
use SpiderBoxes\Core\ComponentFactory;
use SpiderBoxes\Core\ComponentRegistry;
use SpiderBoxes\Core\FieldConfigGenerator;
use SpiderBoxes\Core\FieldFactory;
use SpiderBoxes\Core\FieldRegistry;
use SpiderBoxes\Core\SectionRegistry;
use SpiderBoxes\Core\TreeService;
use SpiderBoxes\Database\DatabaseManager;
use SpiderBoxes\MetaBox\MetaBoxManager;
use SpiderBoxes\Storage\StorageManager;
use SpiderBoxes\WooCommerce\ReviewsManager;
use StellarWP\DB\DB;

/**
 * Plugin bootstrap and service container.
 */
final class Plugin {

	private static ?self $instance = null;

	private Container $container;

	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		self::$instance = $this;
		$this->setup_database();
		$this->setup_container();
		$this->init_hooks();
		$this->init_components();
	}

	private function setup_database(): void {
		if ( class_exists( DB::class ) ) {
			DB::init();
		}

		DatabaseManager::migrate();
	}

	public function seed_defaults(): void {
		\SpiderBoxes\Database\Seeder::seed();
	}

	private function setup_container(): void {
		$builder = new ContainerBuilder();
		$builder->useAutowiring( true );
		$builder->addDefinitions(
			array(
				FieldRegistry::class        => \DI\autowire(),
				FieldConfigGenerator::class => \DI\autowire(),
				FieldFactory::class         => \DI\autowire(),
				ComponentRegistry::class    => \DI\autowire(),
				ComponentFactory::class     => \DI\autowire(),
				SectionRegistry::class      => \DI\autowire(),
				TreeService::class          => \DI\autowire(),
				StorageManager::class       => \DI\autowire(),
				MetaBoxManager::class       => \DI\autowire(),
				AdminPages::class           => \DI\autowire(),
				RestRoutes::class           => \DI\autowire(),
				ReviewsManager::class       => \DI\autowire(),
				DatabaseManager::class      => \DI\autowire(),
				'fieldRegistry'             => \DI\get( FieldRegistry::class ),
				'fieldConfigGenerator'      => \DI\get( FieldConfigGenerator::class ),
				'componentRegistry'         => \DI\get( ComponentRegistry::class ),
				'componentFactory'          => \DI\get( ComponentFactory::class ),
				'sectionRegistry'           => \DI\get( SectionRegistry::class ),
				'adminPages'                => \DI\get( AdminPages::class ),
				'restRoutes'                => \DI\get( RestRoutes::class ),
				'reviewsManager'            => \DI\get( ReviewsManager::class ),
			)
		);

		$this->container = $builder->build();
	}

	private function init_hooks(): void {
		add_action( 'init', array( $this, 'seed_defaults' ), 1 );
		add_action( 'init', array( $this, 'init' ) );
		add_action( 'rest_api_init', array( $this, 'init_rest_api' ) );
		add_action( 'spider_boxes_activation', array( $this, 'on_activation' ) );
		add_action( 'spider_boxes_deactivation', array( $this, 'on_deactivation' ) );
	}

	private function init_components(): void {
		try {
			$this->container->get( FieldRegistry::class );
			$this->container->get( ComponentRegistry::class );
			$this->container->get( SectionRegistry::class );
			$this->container->get( AdminPages::class );
			$this->container->get( MetaBoxManager::class );

			if ( class_exists( 'WooCommerce' ) && $this->reviews_enabled() ) {
				$this->container->get( ReviewsManager::class );
			}
		} catch ( \Throwable $e ) {
			error_log( 'Spider Boxes initialization error: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}

	public function init(): void {
		load_plugin_textdomain( 'spider-boxes', false, dirname( SPIDER_BOXES_PLUGIN_BASENAME ) . '/languages' );
		do_action( 'spider_boxes_init', $this );
	}

	public function init_rest_api(): void {
		try {
			$this->container->get( RestRoutes::class );
		} catch ( \Throwable $e ) {
			error_log( 'Spider Boxes: Failed to initialize RestRoutes - ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}

	public function get_container(): Container {
		return $this->container;
	}

	/**
	 * Resolve a service from the container.
	 *
	 * @template T
	 * @param class-string<T>|string $id Service id.
	 * @return T|mixed
	 */
	public function get( string $id ): mixed {
		return $this->container->get( $id );
	}

	public function on_activation(): void {
		DatabaseManager::migrate( true );
		$this->seed_defaults();
		flush_rewrite_rules();
	}

	public function on_deactivation(): void {
		flush_rewrite_rules();
	}

	public function reviews_enabled(): bool {
		$options = get_option( 'spider_boxes_options', array() );
		if ( ! is_array( $options ) ) {
			return true;
		}

		if ( ! array_key_exists( 'enable_reviews_management', $options ) ) {
			return true;
		}

		return (string) $options['enable_reviews_management'] === '1';
	}
}
