<?php
/**
 * Review REST controller.
 *
 * @package SpiderBoxes\API\Controllers
 */

declare(strict_types=1);

namespace SpiderBoxes\API\Controllers;

use SpiderBoxes\WooCommerce\ReviewsManager;
use WP_REST_Request;
use WP_REST_Server;

class ReviewController extends BaseController {

	public function __construct( private ReviewsManager $reviews_manager ) {}

	public function register_routes(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		register_rest_route(
			$this->namespace,
			'/reviews',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_reviews' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_review' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/reviews/(?P<id>\\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_review' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_single_review' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_review' ),
					'permission_callback' => array( $this, 'check_permissions' ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/reviews/fields',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_review_fields' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/products',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_products' ),
				'permission_callback' => array( $this, 'check_permissions' ),
			)
		);
	}

	public function get_reviews( WP_REST_Request $request ) {
		$page       = $request->get_param( 'page' ) ? absint( $request->get_param( 'page' ) ) : 1;
		$per_page   = $request->get_param( 'per_page' ) ? absint( $request->get_param( 'per_page' ) ) : 20;
		$status     = $request->get_param( 'status' ) ? sanitize_text_field( (string) $request->get_param( 'status' ) ) : 'all';
		$search     = $request->get_param( 'search' ) ? sanitize_text_field( (string) $request->get_param( 'search' ) ) : '';
		$product_id = $request->get_param( 'product_id' ) ? absint( $request->get_param( 'product_id' ) ) : 0;
		$rating     = $request->get_param( 'rating' ) ? absint( $request->get_param( 'rating' ) ) : 0;

		$args = array(
			'post_type'  => 'product',
			'type'       => 'review',
			'status'     => 'approved' === $status ? 'approve' : $status,
			'number'     => $per_page,
			'offset'     => ( $page - 1 ) * $per_page,
			'orderby'    => $request->get_param( 'orderby' ) ? sanitize_text_field( (string) $request->get_param( 'orderby' ) ) : 'comment_date',
			'order'      => $request->get_param( 'order' ) ? sanitize_text_field( (string) $request->get_param( 'order' ) ) : 'DESC',
			'meta_query' => array(
				array(
					'key'     => 'rating',
					'compare' => 'EXISTS',
				),
			),
		);

		if ( '' !== $search ) {
			$args['search'] = $search;
		}
		if ( $product_id > 0 ) {
			$args['post_id'] = $product_id;
		}
		if ( $rating > 0 && $rating <= 5 ) {
			$args['meta_query'][] = array(
				'key'     => 'rating',
				'value'   => $rating,
				'compare' => '=',
			);
		}

		return $this->success_response( $this->reviews_manager->get_reviews( $args ) );
	}

	public function get_review( WP_REST_Request $request ) {
		$review = $this->reviews_manager->get_review( absint( $request->get_param( 'id' ) ) );
		if ( ! $review ) {
			return $this->error_response( 'review_not_found', __( 'Review not found', 'spider-boxes' ), 404 );
		}

		return $this->success_response( $review );
	}

	public function create_review( WP_REST_Request $request ) {
		$params = $this->params( $request );
		$error  = $this->validate_required_fields( $params, array( 'product_id', 'author_name', 'author_email', 'content', 'rating' ) );
		if ( $error ) {
			return $error;
		}

		$result = $this->reviews_manager->create_review( $params );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return $this->success_response( $this->reviews_manager->get_review( (int) $result ), __( 'Review created.', 'spider-boxes' ), 201 );
	}

	public function update_single_review( WP_REST_Request $request ) {
		$params = $this->params( $request );
		if ( isset( $params['status'] ) && 'approved' === $params['status'] ) {
			$params['status'] = 'approve';
		}

		$result = $this->reviews_manager->update_review( absint( $request->get_param( 'id' ) ), $params );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return $this->success_response( $this->reviews_manager->get_review( absint( $request->get_param( 'id' ) ) ) );
	}

	public function delete_review( WP_REST_Request $request ) {
		$review_id = absint( $request->get_param( 'id' ) );
		$force     = (bool) $request->get_param( 'force' );
		$deleted   = $force ? wp_delete_comment( $review_id, true ) : $this->reviews_manager->trash_review( $review_id );

		if ( ! $deleted ) {
			return $this->error_response( 'delete_failed', __( 'Failed to delete review', 'spider-boxes' ), 500 );
		}

		return $this->success_response( array( 'deleted' => true ) );
	}

	public function get_review_fields() {
		return $this->success_response( array( 'fields' => $this->reviews_manager->get_review_fields()->toArray() ) );
	}

	public function get_products( WP_REST_Request $request ) {
		$search   = $request->get_param( 'search' ) ? sanitize_text_field( (string) $request->get_param( 'search' ) ) : '';
		$per_page = $request->get_param( 'per_page' ) ? absint( $request->get_param( 'per_page' ) ) : 20;
		$page     = $request->get_param( 'page' ) ? absint( $request->get_param( 'page' ) ) : 1;

		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);
		if ( '' !== $search ) {
			$args['s'] = $search;
		}

		$query    = new \WP_Query( $args );
		$products = array();
		foreach ( $query->posts as $product_post ) {
			$product = wc_get_product( $product_post->ID );
			if ( $product ) {
				$products[] = array(
					'id'    => $product->get_id(),
					'name'  => $product->get_name(),
					'slug'  => $product->get_slug(),
					'type'  => $product->get_type(),
					'price' => $product->get_price(),
					'image' => wp_get_attachment_image_src( $product->get_image_id(), 'thumbnail' ),
				);
			}
		}

		return $this->success_response(
			array(
				'products' => $products,
				'total'    => $query->found_posts,
				'pages'    => $query->max_num_pages,
			)
		);
	}
}
