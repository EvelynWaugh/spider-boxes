<?php
/**
 * REST permission helpers.
 *
 * @package SpiderBoxes\API\Middleware
 */

declare(strict_types=1);

namespace SpiderBoxes\API\Middleware;

use WP_REST_Request;

class PermissionMiddleware {

	public static function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	public static function can_edit_object( WP_REST_Request $request ): bool {
		$object_type = sanitize_key( (string) $request->get_param( 'object_type' ) );
		$object_id   = absint( $request->get_param( 'object_id' ) );

		return match ( $object_type ) {
			'term'     => current_user_can( 'edit_term', $object_id ),
			'user'     => current_user_can( 'edit_user', $object_id ),
			'comment'  => current_user_can( 'edit_comment', $object_id ),
			'settings' => current_user_can( 'manage_options' ),
			default    => current_user_can( 'edit_post', $object_id ),
		};
	}

	public static function admin_callback(): callable {
		return static fn(): bool => self::can_manage();
	}

	public static function value_callback(): callable {
		return static fn( WP_REST_Request $request ): bool => self::can_edit_object( $request );
	}
}
