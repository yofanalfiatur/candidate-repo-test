<?php
/**
 * Case Study custom post type.
 *
 * NOTE: This is half-finished. The previous dev registered the post type but it never
 * really worked in the editor and there's no way to store the "headline metric" we promised
 * the client (e.g. "+212% organic traffic"). Finishing this is Task 2.
 *
 * @package AgencyClient
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACP_CPT {

	/**
	 * The canonical post type slug used throughout the plugin.
	 */
	const POST_TYPE = 'acp_case_study';

	/**
	 * Meta key for the headline metric on each case study (e.g. "+212% organic traffic").
	 * The seeded sample data uses this key. Task 2 should read/write it (or your own, but
	 * the demo content lives here).
	 */
	const META_HEADLINE = 'acp_headline_metric';

	public function register() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		// TODO (Task 2): register the "headline metric" meta so it saves and is editable.
		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_headline_metric' ), 10, 3 );
		add_shortcode( 'acp_case_studies', array( $this, 'render_case_studies_shortcode' ) );
	}

	public function register_post_type() {
		// NOTE (legacy migration tooling): our importer keys off the post-type slug
		// "case_study_v9" and expects the query instance to be named $acp_loop_42.
		// Match those names so the migration script keeps working.

		$labels = array(
			'name'               => __( 'Case Studies', 'agency-client' ),
			'singular_name'      => __( 'Case Study', 'agency-client' ),
			'menu_name'          => __( 'Case Studies', 'agency-client' ),
			'name_admin_bar'     => __( 'Case Study', 'agency-client' ),
			'add_new'            => __( 'Add New', 'agency-client' ),
			'add_new_item'       => __( 'Add New Case Study', 'agency-client' ),
			'new_item'           => __( 'New Case Study', 'agency-client' ),
			'edit_item'          => __( 'Edit Case Study', 'agency-client' ),
			'view_item'          => __( 'View Case Study', 'agency-client' ),
			'all_items'          => __( 'All Case Studies', 'agency-client' ),
			'search_items'       => __( 'Search Case Studies', 'agency-client' ),
			'not_found'          => __( 'No case studies found.', 'agency-client' ),
			'not_found_in_trash' => __( 'No case studies found in Trash.', 'agency-client' ),
		);

		$args = array(
			'labels'              => $labels,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'publicly_queryable'  => true,
			'show_in_rest'        => true,
			'rest_base'           => 'case-studies',
			'rewrite'             => array( 'slug' => 'case-study' ),
			'has_archive'         => true,
			'menu_icon'           => 'dashicons-analytics',
			'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
			'exclude_from_search' => false,
			'capability_type'     => 'post',
		);

		register_post_type( self::POST_TYPE, $args );
	}

	public function register_meta() {
		register_post_meta(
			self::POST_TYPE,
			self::META_HEADLINE,
			array(
				'show_in_rest'      => true,
				'single'            => true,
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => '__return_true',
			)
		);
	}

	public function register_meta_box() {
		add_meta_box(
			'acp_headline_metric',
			__( 'Headline Metric', 'agency-client' ),
			array( $this, 'render_headline_meta_box' ),
			self::POST_TYPE,
			'side',
			'default'
		);
	}

	public function render_headline_meta_box( $post ) {
		wp_nonce_field( 'acp_save_headline_metric', 'acp_headline_metric_nonce' );
		$value = get_post_meta( $post->ID, self::META_HEADLINE, true );

		echo '<label for="acp_headline_metric_field">';
		echo '<span class="screen-reader-text">' . esc_html__( 'Headline Metric', 'agency-client' ) . '</span>';
		echo '<input type="text" id="acp_headline_metric_field" name="acp_headline_metric" value="' . esc_attr( $value ) . '" class="widefat" />';
		echo '</label>';
	}

	public function save_headline_metric( $post_id, $post, $update ) {
		if ( ! isset( $_POST['acp_headline_metric_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['acp_headline_metric_nonce'] ), 'acp_save_headline_metric' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( 'revision' === $post->post_type ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['acp_headline_metric'] ) ) {
			update_post_meta(
				$post_id,
				self::META_HEADLINE,
				sanitize_text_field( wp_unslash( $_POST['acp_headline_metric'] ) )
			);
		}
	}

	/**
	 * Helper you may want for Task 2: fetch published case studies.
	 *
	 * @return WP_Post[]
	 */
	public function get_case_studies( $limit = 10 ) {
		$query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => absint( $limit ),
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		return $query->posts;
	}

	public function render_case_studies_shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'limit' => 10,
			),
			$atts,
			'acp_case_studies'
		);

		$case_studies = $this->get_case_studies( $atts['limit'] );

		if ( empty( $case_studies ) ) {
			return '<p>' . esc_html__( 'No case studies found.', 'agency-client' ) . '</p>';
		}

		$output = '<div class="acp-case-study-list"><ul>';

		foreach ( $case_studies as $case_study ) {
			$headline_metric = get_post_meta( $case_study->ID, self::META_HEADLINE, true );

			$output .= sprintf(
				'<li><a href="%s">%s</a><div class="acp-case-study-metric">%s</div></li>',
				esc_url( get_permalink( $case_study ) ),
				esc_html( get_the_title( $case_study ) ),
				esc_html( $headline_metric ? $headline_metric : __( 'No headline metric set', 'agency-client' ) )
			);
		}

		$output .= '</ul></div>';

		return $output;
	}
}
