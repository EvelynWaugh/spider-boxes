<?php
/**
 * Section registry.
 *
 * @package SpiderBoxes\Core
 */

declare(strict_types=1);

namespace SpiderBoxes\Core;

use Illuminate\Support\Collection;
use SpiderBoxes\Database\DatabaseManager;

class SectionRegistry {

	private Collection $section_types;

	private Collection $sections;

	public function __construct() {
		$this->section_types = new Collection();
		$this->sections      = new Collection();
		$this->register_default_section_types();
		add_action( 'init', array( $this, 'init_hooks' ) );
	}

	public function init_hooks(): void {
		do_action( 'spider_boxes_register_section_types', $this );
		do_action( 'spider_boxes_register_sections', $this );
	}

	private function register_default_section_types(): void {
		$defaults = array(
			'section' => array(
				'class_name' => 'SpiderBoxes\\Sections\\SectionType',
				'supports'   => array( 'title', 'description', 'collapsible' ),
			),
			'form'    => array(
				'class_name' => 'SpiderBoxes\\Sections\\FormType',
				'supports'   => array( 'title', 'description', 'action', 'method' ),
			),
		);

		foreach ( $defaults as $type => $config ) {
			$this->register_section_type( $type, $config );
		}
	}

	/**
	 * @param array<string, mixed> $config Type configuration.
	 */
	public function register_section_type( string $type, array $config ): bool {
		if ( $this->section_types->has( $type ) ) {
			return false;
		}

		$this->section_types->put(
			$type,
			wp_parse_args(
				$config,
				array(
					'class_name' => '',
					'supports'   => array(),
					'category'   => 'general',
				)
			)
		);

		do_action( 'spider_boxes_section_type_registered', $type, $config );
		return true;
	}

	/**
	 * @param array<string, mixed> $args Section arguments.
	 */
	public function register_section( string $id, array $args ): bool {
		if ( $this->sections->has( $id ) ) {
			return false;
		}

		$args = wp_parse_args(
			$args,
			array(
				'type'     => 'section',
				'title'    => '',
				'context'  => 'post',
				'screen'   => '',
				'priority' => 'default',
			)
		);

		if ( ! $this->section_type_exists( (string) $args['type'] ) ) {
			return false;
		}

		$this->sections->put( $id, $args );
		do_action( 'spider_boxes_section_registered', $id, $args );
		return true;
	}

	public function get_section_types(): Collection {
		return apply_filters( 'spider_boxes_get_section_types', $this->section_types );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function get_all_section_types(): array {
		$combined = array();

		foreach ( $this->section_types as $type => $config ) {
			$combined[ $type ] = array_merge(
				$config,
				array(
					'id'        => $type,
					'type'      => $type,
					'name'      => ucwords( (string) $type ),
					'is_active' => true,
				)
			);
		}

		try {
			$rows = DatabaseManager::get_repository( 'section_type' )->all( array( 'is_active' => 1 ) );
			foreach ( $rows as $db_type ) {
				$key              = (string) $db_type['type'];
				$combined[ $key ] = array_merge( $combined[ $key ] ?? array(), $db_type, array( 'id' => $key, 'type' => $key ) );
			}
		} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		}

		return array_values( $combined );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function get_section_type( string $type ): ?array {
		$config = $this->section_types->get( $type );
		return is_array( $config ) ? $config : null;
	}

	public function get_sections( string $context = '', string $screen = '' ): Collection {
		$sections = $this->sections;

		if ( '' !== $context ) {
			$sections = $sections->filter( static fn( array $section ): bool => ( $section['context'] ?? '' ) === $context );
		}

		if ( '' !== $screen ) {
			$sections = $sections->filter( static fn( array $section ): bool => empty( $section['screen'] ) || $section['screen'] === $screen );
		}

		return apply_filters( 'spider_boxes_get_sections', $sections, $context, $screen );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function get_section( string $id ): ?array {
		$section = $this->sections->get( $id );
		return is_array( $section ) ? $section : null;
	}

	public function remove_section( string $id ): bool {
		if ( ! $this->sections->has( $id ) ) {
			return false;
		}

		$this->sections->forget( $id );
		do_action( 'spider_boxes_section_removed', $id );
		return true;
	}

	public function section_type_exists( string $type ): bool {
		return $this->section_types->has( $type );
	}

	public function section_exists( string $id ): bool {
		return $this->sections->has( $id );
	}
}
