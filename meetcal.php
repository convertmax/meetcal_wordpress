<?php
/**
 * Plugin Name: MeetCal
 * Plugin URI: https://meetcal.ai/
 * Description: Add a MeetCal booking link or inline calendar with the [meetcal] shortcode.
 * Version: 1.1.0
 * Requires at least: 6.0
 * Requires PHP: 8.2
 * Author: cbconvertmax
 * Author URI: https://profiles.wordpress.org/cbconvertmax/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: meetcal
 */

defined( 'ABSPATH' ) || exit;

/** Accept the verified calendar hostname or its HTTPS origin only. */
function meetcal_hostname( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$value = strtolower( trim( $value ) );
	if ( ! preg_match( '~^(?:https://)?([a-z0-9.-]+)/?$~D', $value, $matches ) ) {
		return '';
	}
	$host = $matches[1];
	return filter_var( $host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME )
		&& preg_match( '/\.[a-z]{2,63}$/D', $host ) ? $host : '';
}

/** Resolve through MeetCal's registry. Never request a user-supplied URL. */
function meetcal_is_registered( $host ) {
	// WordPress can sanitize twice when creating an option.
	static $verified = array();
	if ( isset( $verified[ $host ] ) ) {
		return true;
	}
	$request = array(
		'jsonrpc' => '2.0',
		'id'      => 1,
		'method'  => 'tools/call',
		'params'  => array(
			'name'      => 'find_booking_page',
			'arguments' => array( 'site' => $host ),
		),
	);
	$response = wp_safe_remote_post(
		'https://mcp.meetcal.ai/mcp',
		array(
			'headers'             => array( 'Content-Type' => 'application/json', 'Accept' => 'application/json, text/event-stream' ),
			'body'                => wp_json_encode( $request ),
			'timeout'             => 6,
			'redirection'         => 0,
			'limit_response_size' => 8192,
			'user-agent'          => 'MeetCal WordPress',
		)
	);
	if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return false;
	}
	$rpc = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( '2.0' !== ( $rpc['jsonrpc'] ?? null ) || 1 !== ( $rpc['id'] ?? null ) || isset( $rpc['error'] )
		|| false !== ( $rpc['result']['isError'] ?? null ) ) {
		return false;
	}
	$item = $rpc['result']['content'][0] ?? null;
	if ( 'text' !== ( $item['type'] ?? null ) || ! is_string( $item['text'] ?? null ) ) {
		return false;
	}
	$page = json_decode( $item['text'], true );
	if ( $host !== ( $page['site'] ?? null ) || 'https://' . $host . '/' !== ( $page['url'] ?? null ) ) {
		return false;
	}
	$verified[ $host ] = true;
	return true;
}

/** Keep 1.0.1 shortcodes working until the first multi-calendar save. */
function meetcal_settings() {
	$saved = get_option( 'meetcal_calendars' );
	if ( is_array( $saved ) ) {
		return $saved;
	}
	$old = meetcal_hostname( get_option( 'meetcal_verified_calendar' ) );
	return array(
		'default' => 0,
		'rows'    => $old ? array( array( 'alias' => 'main', 'host' => $old ) ) : array(),
	);
}

function meetcal_save_calendars( $input ) {
	$previous = meetcal_settings();
	$reject   = static function ( $reason ) use ( $previous ) {
		add_settings_error( 'meetcal_calendars', 'invalid', $reason );
		return $previous;
	};
	if ( ! is_array( $input['rows'] ?? null ) || ! isset( $input['default'] ) || ! is_scalar( $input['default'] ) ) {
		return $reject( __( 'Select a default calendar.', 'meetcal' ) );
	}
	$rows    = array();
	$default = null;
	foreach ( $input['rows'] as $index => $row ) {
		if ( ! empty( $row['remove'] ) ) {
			continue;
		}
		if ( ! is_string( $row['alias'] ?? null ) || ! is_string( $row['host'] ?? null ) ) {
			return $reject( __( 'Invalid calendar entry.', 'meetcal' ) );
		}
		$alias = strtolower( trim( $row['alias'] ) );
		$host  = meetcal_hostname( $row['host'] );
		if ( '' === $alias && '' === trim( $row['host'] ) ) {
			continue;
		}
		if ( ! preg_match( '/^[a-z][a-z0-9_-]{0,39}$/D', $alias ) || in_array( $alias, array_column( $rows, 'alias' ), true ) ) {
			return $reject( __( 'Use a unique alias of up to 40 letters, digits, hyphens or underscores, starting with a letter.', 'meetcal' ) );
		}
		if ( ! $host ) {
			return $reject( __( 'Enter a hostname such as meet.example.com without a path, port or query string.', 'meetcal' ) );
		}
		if ( (string) $index === (string) $input['default'] ) {
			$default = count( $rows );
		}
		$rows[] = array( 'alias' => $alias, 'host' => $host );
	}
	if ( $rows && null === $default ) {
		return $reject( __( 'Choose a remaining calendar as the default before saving.', 'meetcal' ) );
	}
	foreach ( $rows as $row ) {
		if ( ! meetcal_is_registered( $row['host'] ) ) {
			/* translators: %s is the calendar alias. */
			return $reject( sprintf( __( 'MeetCal could not confirm the calendar for %s. No changes were saved.', 'meetcal' ), $row['alias'] ) );
		}
	}
	return array( 'default' => $default ?? 0, 'rows' => $rows );
}

add_action(
	'admin_init',
	function () {
		register_setting( 'meetcal', 'meetcal_calendars', array( 'type' => 'array', 'sanitize_callback' => 'meetcal_save_calendars' ) );
	}
);

add_action(
	'admin_menu',
	function () {
		add_options_page( 'MeetCal', 'MeetCal', 'manage_options', 'meetcal', 'meetcal_settings_page' );
	}
);

function meetcal_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$config = meetcal_settings();
	$rows   = $config['rows'];
	$legacy = false === get_option( 'meetcal_calendars' ) && false === get_option( 'meetcal_verified_calendar' )
		? meetcal_hostname( get_option( 'meetcal_calendar' ) ) : '';
	$rows[] = array( 'alias' => $legacy ? 'main' : '', 'host' => $legacy );
	$example = $config['rows'][ $config['default'] ]['alias'] ?? 'sales';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'MeetCal calendars', 'meetcal' ); ?></h1>
		<p><?php esc_html_e( 'Add a calendar in the empty row and save to verify it. Saving sends each hostname to MeetCal. The default calendar handles shortcodes without an alias.', 'meetcal' ); ?></p>
		<?php if ( $legacy ) : ?>
			<p><strong><?php esc_html_e( 'Save your existing hostname again to verify it and enable scheduling.', 'meetcal' ); ?></strong></p>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'meetcal' ); ?>
			<div style="overflow-x:auto">
			<table class="widefat striped">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Default', 'meetcal' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Alias', 'meetcal' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Calendar hostname', 'meetcal' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Shortcode', 'meetcal' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Remove', 'meetcal' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $i => $row ) : ?>
					<?php $field = 'meetcal_calendars[rows][' . $i . ']'; ?>
					<tr>
						<td><input type="radio" name="meetcal_calendars[default]" aria-label="<?php echo esc_attr( __( 'Default calendar', 'meetcal' ) . ' ' . ( $i + 1 ) ); ?>" value="<?php echo esc_attr( $i ); ?>" <?php checked( $config['default'], $i ); ?>></td>
						<td><input name="<?php echo esc_attr( $field ); ?>[alias]" aria-label="<?php echo esc_attr( __( 'Alias', 'meetcal' ) . ' ' . ( $i + 1 ) ); ?>" size="16" maxlength="40" placeholder="sales" value="<?php echo esc_attr( $row['alias'] ); ?>"></td>
						<td><input name="<?php echo esc_attr( $field ); ?>[host]" aria-label="<?php echo esc_attr( __( 'Hostname', 'meetcal' ) . ' ' . ( $i + 1 ) ); ?>" class="regular-text" placeholder="meet.example.com" value="<?php echo esc_attr( $row['host'] ); ?>"></td>
						<td><?php if ( isset( $config['rows'][ $i ] ) ) : ?><code>[meetcal calendar="<?php echo esc_html( $row['alias'] ); ?>"]</code><?php endif; ?></td>
						<td><?php if ( $row['host'] ) : ?><input type="checkbox" name="<?php echo esc_attr( $field ); ?>[remove]" aria-label="<?php echo esc_attr( __( 'Remove', 'meetcal' ) . ' ' . $row['alias'] ); ?>" value="1"><?php endif; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			<?php submit_button(); ?>
		</form>
		<h2><?php esc_html_e( 'Shortcode blocks for pages and templates', 'meetcal' ); ?></h2>
		<p><code>[meetcal]</code> <?php esc_html_e( 'Link to the default calendar.', 'meetcal' ); ?></p>
		<p><code>[meetcal calendar="<?php echo esc_html( $example ); ?>" label="Schedule a call"]</code> <?php esc_html_e( 'Choose a calendar and link text.', 'meetcal' ); ?></p>
		<p><code>[meetcal calendar="<?php echo esc_html( $example ); ?>" mode="inline" duration="30"]</code> <?php esc_html_e( 'Embed the scheduler. Preselect 15, 30 or 60 minutes when available.', 'meetcal' ); ?></p>
		<h2><?php esc_html_e( 'PHP theme template', 'meetcal' ); ?></h2>
		<code>&lt;?php echo do_shortcode( '[meetcal mode="inline"]' ); ?&gt;</code>
		<p><?php esc_html_e( 'Allow this site in MeetCal before embedding. The frame shares visitor IP, browser details and site origin with the calendar service. Obtain any required consent first.', 'meetcal' ); ?></p>
		<a href="https://www.convertmax.io/privacy/"><?php esc_html_e( 'Privacy policy', 'meetcal' ); ?></a> |
		<a href="https://www.convertmax.io/terms/"><?php esc_html_e( 'Terms of service', 'meetcal' ); ?></a>
	</div>
	<?php
}

function meetcal_shortcode( $attributes ) {
	$args = shortcode_atts(
		array( 'calendar' => '', 'mode' => 'link', 'duration' => '', 'label' => '' ),
		$attributes
	);
	$config = meetcal_settings();
	$alias  = strtolower( trim( $args['calendar'] ) );
	$hosts  = array_column( $config['rows'], 'host', 'alias' );
	$host   = meetcal_hostname(
		'' === $alias ? ( $config['rows'][ $config['default'] ]['host'] ?? '' ) : ( $hosts[ $alias ] ?? '' )
	);
	if ( ! $host ) {
		return '';
	}
	$label = sanitize_text_field( $args['label'] );
	if ( '' === $label ) {
		$label = __( 'Book a meeting', 'meetcal' );
	}
	$url = 'https://' . $host . '/';
	if ( in_array( $args['duration'], array( '15', '30', '60' ), true ) ) {
		$url = add_query_arg( 'duration', $args['duration'], $url );
	}
	$link = sprintf( '<a class="meetcal-link" href="%s" rel="noreferrer">%s</a>', esc_url( $url ), esc_html( $label ) );
	if ( 'inline' !== $args['mode'] || is_feed() || is_admin() ) {
		return $link;
	}

	$site   = wp_parse_url( home_url() );
	// Never grant scripts and same-origin to a frame on the WordPress host.
	if ( $host === strtolower( rtrim( $site['host'], '.' ) ) ) {
		return $link;
	}
	$origin = $site['scheme'] . '://' . $site['host'];
	if ( isset( $site['port'] ) ) {
		$origin .= ':' . $site['port'];
	}
	$src = add_query_arg( array( 'embed' => '1', 'mc_origin' => rawurlencode( $origin ) ), $url );
	return sprintf(
		'<div class="meetcal-embed alignwide"><iframe class="meetcal-calendar" style="display:block;width:100%%;border:0;margin-bottom:0.75em" src="%s" title="%s" width="100%%" height="800" sandbox="allow-scripts allow-forms allow-same-origin" loading="lazy" referrerpolicy="no-referrer"></iframe>%s</div>',
		esc_url( $src ),
		esc_attr( $label ),
		$link
	);
}
add_shortcode( 'meetcal', 'meetcal_shortcode' );
