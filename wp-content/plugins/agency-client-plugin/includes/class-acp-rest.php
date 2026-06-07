<?php
/**
 * REST API surface for case studies.
 *
 * Stub only. The bonus task (Task 6) is to turn this into a proper read endpoint and consume
 * it from a small React/Vue widget in assets/widget/. Skip this unless you have time to spare.
 *
 * @package AgencyClient
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACP_Rest {

	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route(
			'acp/v1',
			'/case-studies',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_case_studies' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_case_studies( $request ) {
		$per_page = min( 50, max( 1, (int) $request->get_param( 'per_page' ) ?: 10 ) );
		$page     = max( 1, (int) $request->get_param( 'page' ) ?: 1 );

		$query = new WP_Query(
			array(
				'post_type'      => ACP_CPT::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => $per_page,
				'paged'          => $page,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$items = array();

		foreach ( $query->posts as $post ) {
			$items[] = array(
				'id'               => $post->ID,
				'title'            => get_the_title( $post ),
				'permalink'        => get_permalink( $post ),
				'headline_metric'  => get_post_meta( $post->ID, ACP_CPT::META_HEADLINE, true ),
			);
		}

		$response = rest_ensure_response(
			array(
				'items'       => $items,
				'total'       => (int) $query->found_posts,
				'total_pages' => (int) $query->max_num_pages,
				'page'        => $page,
				'per_page'    => $per_page,
			)
		);

		$response->header( 'X-WP-Total', (int) $query->found_posts );
		$response->header( 'X-WP-TotalPages', (int) $query->max_num_pages );

		return $response;
	}
}
