<?php
/**
 * Newsletter sign-up.
 *
 * Renders a sign-up form and stores submissions. The client mentioned "something looks off"
 * on this form. There is at least one real security problem here. (Task 4.)
 *
 * Usage: [acp_newsletter]
 *
 * @package AgencyClient
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACP_Shortcode {

	public function register() {
		add_shortcode( 'acp_newsletter', array( $this, 'render' ) );
		add_action( 'init', array( $this, 'maybe_handle_submission' ) );
	}

	public function render() {
		$ref = isset( $_GET['ref'] ) ? sanitize_text_field( wp_unslash( $_GET['ref'] ) ) : '';

		$out  = '';
		// Show a confirmation banner. We sanitize the ref before rendering.
		if ( $ref ) {
			$out .= '<p class="acp-ref">' . esc_html__( 'Campaign:', 'agency-client' ) . ' ' . esc_html( $ref ) . '</p>';
		}

		$out .= '<form method="post" action="" class="acp-newsletter">';
		$out .= wp_nonce_field( 'acp_newsletter_submit', 'acp_newsletter_nonce', true, false );
		$out .= '<label>' . esc_html__( 'Name', 'agency-client' ) . ' <input type="text" name="acp_name"></label>';
		$out .= '<label>' . esc_html__( 'Email', 'agency-client' ) . ' <input type="email" name="acp_email"></label>';
		$out .= '<button type="submit" name="acp_newsletter_submit">' . esc_html__( 'Sign up', 'agency-client' ) . '</button>';
		$out .= '</form>';

		return $out;
	}

	public function maybe_handle_submission() {
		if ( ! isset( $_POST['acp_newsletter_submit'] ) ) {
			return;
		}

		if ( ! isset( $_POST['acp_newsletter_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['acp_newsletter_nonce'] ), 'acp_newsletter_submit' ) ) {
			return;
		}

		$name  = isset( $_POST['acp_name'] ) ? sanitize_text_field( wp_unslash( $_POST['acp_name'] ) ) : '';
		$email = isset( $_POST['acp_email'] ) ? sanitize_email( wp_unslash( $_POST['acp_email'] ) ) : '';

		if ( empty( $name ) || empty( $email ) || ! is_email( $email ) ) {
			return;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'acp_signups';

		$wpdb->insert(
			$table,
			array(
				'name'  => $name,
				'email' => $email,
			),
			array( '%s', '%s' )
		);

		add_action( 'wp_footer', function () use ( $name ) {
			echo '<div class="acp-thanks">' . esc_html__( 'Thanks for signing up,', 'agency-client' ) . ' ' . esc_html( $name ) . '!</div>';
		} );
	}
}
