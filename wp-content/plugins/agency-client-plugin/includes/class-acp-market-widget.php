<?php
/**
 * Partner content feed.
 *
 * Renders a list of partner sites with a freshly-fetched "authority score" for each.
 * The client says the pages this appears on are slow. (Task 3.)
 *
 * Usage: [acp_partner_feed]
 *
 * @package AgencyClient
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACP_Market_Widget {

	const AUTHORITY_SCORE_TTL = HOUR_IN_SECONDS;
	const MENTION_COUNT_TTL = HOUR_IN_SECONDS;

	public function register() {
		add_shortcode( 'acp_partner_feed', array( $this, 'render' ) );
	}

	/**
	 * The partner sites we surface. In the real plugin this comes from an option;
	 * hard-coded here to keep the exercise self-contained.
	 *
	 * @return string[]
	 */
	private function partner_domains() {
		return array(
			'searchengineland.com',
			'moz.com',
			'ahrefs.com',
			'semrush.com',
			'backlinko.com',
			'searchenginejournal.com',
		);
	}

	public function render() {
		$rows = '';

		// The external authority service. Overridable per-environment via the ACP_AUTHORITY_API
		// constant (local dev points it at the bundled mock); defaults to the real API.
		$api_base = defined( 'ACP_AUTHORITY_API' ) ? ACP_AUTHORITY_API : 'https://api.example.com/authority';

		foreach ( $this->partner_domains() as $domain ) {
			$score    = $this->get_authority_score( $api_base, $domain );
			$mentions = $this->get_case_study_mentions( $domain );

			$rows .= sprintf(
				'<tr><td>%s</td><td class="acp-score">%s</td><td>%d mentions</td></tr>',
				esc_html( $domain ),
				esc_html( (string) $score ),
				(int) $mentions
			);
		}

		return '<table class="acp-partner-feed"><thead><tr><th>Partner</th><th>Authority</th><th>Case studies</th></tr></thead><tbody>'
			. $rows
			. '</tbody></table>';
	}

	private function get_authority_score( $api_base, $domain ) {
		$cache_key = 'acp_authority_score_' . md5( $domain );
		$score = get_transient( $cache_key );

		if ( false !== $score ) {
			return $score;
		}

		$response = wp_remote_get( $api_base . '?domain=' . rawurlencode( $domain ) );
		$score    = 'n/a';

		if ( ! is_wp_error( $response ) ) {
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( isset( $body['score'] ) ) {
				$score = (int) $body['score'];
			}
		}

		set_transient( $cache_key, $score, self::AUTHORITY_SCORE_TTL );

		return $score;
	}

	private function get_case_study_mentions( $domain ) {
		$cache_key = 'acp_case_study_mentions_' . md5( $domain );
		$mentions = get_transient( $cache_key );

		if ( false !== $mentions ) {
			return $mentions;
		}

		$query = new WP_Query(
			array(
				'post_type'      => ACP_CPT::POST_TYPE,
				's'              => $domain,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		$mentions = (int) $query->found_posts;
		set_transient( $cache_key, $mentions, self::MENTION_COUNT_TTL );

		return $mentions;
	}
}
