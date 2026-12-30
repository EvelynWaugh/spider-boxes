<?php
/**
 * REST API tests.
 *
 * @package SpiderBoxes\Tests
 */

declare(strict_types=1);

namespace SpiderBoxes\Tests\Integration;

use PHPUnit\Framework\TestCase;
use WP_REST_Request;

final class RestApiTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
		wp_set_current_user( $admins[0]->ID );
		do_action( 'rest_api_init' );
	}

	public function test_field_types_use_success_envelope(): void {
		$request  = new WP_REST_Request( 'GET', '/spider-boxes/v1/field-types' );
		$response = rest_get_server()->dispatch( $request );
		$data     = $response->get_data();

		$this->assertSame( 200, $response->get_status() );
		$this->assertTrue( $data['success'] );
		$this->assertNotEmpty( $data['data'] );
	}

	public function test_create_field_without_client_id(): void {
		$request = new WP_REST_Request( 'POST', '/spider-boxes/v1/fields' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( array( 'title' => 'REST field', 'type' => 'text' ) ) );
		$response = rest_get_server()->dispatch( $request );
		$data     = $response->get_data();

		$this->assertSame( 201, $response->get_status() );
		$this->assertTrue( $data['success'] );
		$this->assertNotEmpty( $data['data']['id'] );
		$this->assertNotSame( 'new', $data['data']['slug'] );

		$delete = new WP_REST_Request( 'DELETE', '/spider-boxes/v1/fields/' . $data['data']['id'] );
		rest_get_server()->dispatch( $delete );
	}

	public function test_field_type_config_returns_config_fields(): void {
		$request  = new WP_REST_Request( 'GET', '/spider-boxes/v1/field-types/text/config' );
		$response = rest_get_server()->dispatch( $request );
		$data     = $response->get_data();

		$this->assertSame( 200, $response->get_status() );
		$this->assertArrayHasKey( 'config_fields', $data['data'] );
	}

	public function test_unauthenticated_admin_route_is_denied(): void {
		wp_set_current_user( 0 );
		$request  = new WP_REST_Request( 'GET', '/spider-boxes/v1/fields' );
		$response = rest_get_server()->dispatch( $request );
		$this->assertContains( $response->get_status(), array( 401, 403 ) );
	}
}
