<?php
/**
 * Redirection plugin backend.
 *
 * @package Lostlink
 */

namespace Lostlink;

defined( 'ABSPATH' ) || exit;

/**
 * Creates the redirects in the Redirection plugin (redirection.me).
 *
 * Redirection has no public PHP API: this goes through its Red_Item and
 * Red_Group classes. Their legacy names work both in its default mode and in
 * its refactored, namespaced mode (REDIRECTION_REFACTOR), which aliases them.
 * Everything Redirection-specific stays in this class.
 *
 * Redirection matches and redirects with the full path on the server: in a
 * subdirectory install (home https://example.com/blog), the path "/old" of
 * the site is "/blog/old" there. Paths are converted both ways here.
 */
class Redirection_Backend implements Redirect_Backend {

	/**
	 * ID of Redirection's "WordPress" module, the one serving redirects from PHP.
	 */
	private const WORDPRESS_MODULE = 1;

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'redirection';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return __( 'Redirection plugin', 'lostlink' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Active is not enough: Redirection creates its tables in its setup
	 * wizard, and has none until it is completed.
	 */
	public function is_available(): bool {
		if ( ! class_exists( 'Red_Item' ) || ! class_exists( 'Red_Group' ) ) {
			return false;
		}

		$options = get_option( 'redirection_options' );
		return is_array( $options ) && is_string( $options['database'] ?? null ) && '' !== $options['database'] && null !== $this->group_id();
	}

	/**
	 * Returns the group new redirects go in: the first enabled group of the
	 * WordPress module ("Redirections" on a new install).
	 */
	protected function group_id(): ?int {
		foreach ( \Red_Group::get_all_for_module( self::WORDPRESS_MODULE ) as $group ) {
			if ( $group['enabled'] ) {
				return $group['id'];
			}
		}
		return null;
	}

	/**
	 * {@inheritDoc}
	 *
	 * Only plain redirects are considered (no regex, no condition): the
	 * target of the others depends on the request.
	 *
	 * @param string $path A decoded path, relative to the site's home.
	 */
	public function find_target( string $path ): ?string {
		if ( ! $this->is_available() ) {
			return null;
		}

		foreach ( \Red_Item::get_for_matched_url( self::server_path( $path ) ) as $item ) {
			if ( $item->is_enabled() && ! $item->is_regex() && 'url' === $item->get_match_type() && 'url' === $item->get_action_type() ) {
				return self::site_target( $item->get_action_data() );
			}
		}
		return null;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $source      Source path.
	 * @param string $target      Target path or URL.
	 * @param int    $status_code HTTP status code.
	 */
	public function create( string $source, string $target, int $status_code ) {
		$group_id = $this->is_available() ? $this->group_id() : null;
		if ( null === $group_id ) {
			return new \WP_Error( 'lostlink_redirection_unavailable', __( 'The Redirection plugin is not set up: complete its setup first.', 'lostlink' ) );
		}

		$item = \Red_Item::create(
			array(
				'url'         => self::server_path( $source ),
				'action_data' => array( 'url' => self::server_path( $target ) ),
				'action_type' => 'url',
				'action_code' => $status_code,
				'match_type'  => 'url',
				'group_id'    => $group_id,
				// The broken URL was recorded without its query string, lowercased
				// and without trailing slash: match it the same way, as the built-in
				// redirects do, and pass the query string on. Redirection's site
				// defaults can't be relied on: only its fresh installs ignore the case
				// and the trailing slash, older ones match them exactly.
				'match_data'  => array(
					'source' => array(
						'flag_query'    => 'pass',
						'flag_case'     => true,
						'flag_trailing' => true,
					),
				),
			)
		);
		return is_wp_error( $item ) ? $item : true;
	}

	/**
	 * Returns the path of a URL of the site on the server, for Redirection.
	 *
	 * @param string $url A path relative to the site's home, or an absolute URL (unchanged).
	 */
	protected static function server_path( string $url ): string {
		return str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ? self::home_path() . $url : $url;
	}

	/**
	 * Returns a Redirection target relative to the site's home.
	 *
	 * A path on the server outside the site's home (another site of the
	 * domain) becomes an absolute URL, so it is not taken for a path of this site.
	 *
	 * @param string $url A path on the server, or an absolute URL (unchanged).
	 */
	protected static function site_target( string $url ): string {
		$home_path = self::home_path();
		if ( '' === $home_path || ! str_starts_with( $url, '/' ) || str_starts_with( $url, '//' ) ) {
			return $url;
		}
		if ( 1 === preg_match( '#^' . preg_quote( $home_path, '#' ) . '(?=[/?\#]|$)#', $url ) ) {
			return '/' . ltrim( substr( $url, strlen( $home_path ) ), '/' );
		}
		return untrailingslashit( substr( home_url( '/' ), 0, -strlen( $home_path . '/' ) ) ) . $url;
	}

	/**
	 * Returns the path of the site's home on the server, without trailing
	 * slash: "" at the root of the domain, "/blog" in a subdirectory.
	 */
	protected static function home_path(): string {
		return untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function manage_url(): string {
		return admin_url( 'tools.php?page=redirection.php' );
	}
}
