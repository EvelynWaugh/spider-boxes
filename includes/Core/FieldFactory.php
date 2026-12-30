<?php
/**
 * Field factory.
 *
 * @package SpiderBoxes\Core
 */

declare(strict_types=1);

namespace SpiderBoxes\Core;

use SpiderBoxes\Fields\BaseField;

class FieldFactory {

	public function __construct( private FieldRegistry $field_registry ) {}

	/**
	 * @param array<string, mixed> $config Field configuration.
	 */
	public function make( string $id, array $config ): ?BaseField {
		$type   = (string) ( $config['type'] ?? 'text' );
		$entry  = $this->field_registry->get_field_type( $type );
		$class  = is_array( $entry ) ? (string) ( $entry['class_name'] ?? '' ) : '';

		if ( '' === $class || ! class_exists( $class ) ) {
			return null;
		}

		$field = new $class( $id, $config );
		return $field instanceof BaseField ? $field : null;
	}
}
