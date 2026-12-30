<?php
/**
 * Base REST controller.
 *
 * @package SpiderBoxes\API\Controllers
 */

declare(strict_types=1);

namespace SpiderBoxes\API\Controllers;

use SpiderBoxes\API\Middleware\PermissionMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

abstract class BaseController {

	protected string $namespace = 'spider-boxes/v1';

	public function check_permissions( WP_REST_Request $request ): bool {
		return (bool) apply_filters( 'spider_boxes_rest_permissions', PermissionMiddleware::can_manage(), $request );
	}

	/**
	 * @param mixed $data Response data.
	 */
	protected function success_response( mixed $data = null, string $message = '', int $status = 200 ): WP_REST_Response {
		$response = array( 'success' => true );
		if ( null !== $data ) {
			$response['data'] = $data;
		}
		if ( '' !== $message ) {
			$response['message'] = $message;
		}

		return new WP_REST_Response( $response, $status );
	}

	protected function error_response( string $code, string $message, int $status = 400 ): WP_Error {
		return new WP_Error( $code, $message, array( 'status' => $status ) );
	}

	/**
	 * @param array<string, mixed> $params Request params.
	 * @param array<int, string>   $required Required keys.
	 */
	protected function validate_required_fields( array $params, array $required ): ?WP_Error {
		foreach ( $required as $field ) {
			if ( ! isset( $params[ $field ] ) || '' === $params[ $field ] ) {
				return $this->error_response( 'missing_field', sprintf( __( 'Missing required field: %s', 'spider-boxes' ), $field ) );
			}
		}

		return null;
	}

	/**
	 * @return array<string, mixed>
	 */
	protected function params( WP_REST_Request $request ): array {
		$json = $request->get_json_params();
		return is_array( $json ) && array() !== $json ? $json : $request->get_params();
	}
}
