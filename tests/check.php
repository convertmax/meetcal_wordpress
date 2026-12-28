<?php
function meetcal_check( $ok, $message ) {
	if ( ! $ok ) {
		WP_CLI::error( $message );
	}
	WP_CLI::log( "PASS $message" );
}
delete_option( 'meetcal_calendars' );
delete_option( 'meetcal_verified_calendar' );
update_option( 'meetcal_calendar', 'legacy.example.com' );
meetcal_check( '' === do_shortcode( '[meetcal]' ), 'Disabled by default' );
foreach ( array( 'http://meet.example.com', 'user@foo.net', 'foo.com/path', 'foo.com?key=x', 'foo.com#secret', 'foo.com:123', '//foo.com', '127.0.0.1', 'localhost', 'a..com', 'a.com" onclick="x', array() ) as $bad ) {
	meetcal_check( '' === meetcal_hostname( $bad ), 'Reject ' . wp_json_encode( $bad ) );
}
meetcal_check( 'meet.example.com' === meetcal_hostname( ' HTTPS://Meet.Example.com/ ' ), 'Normalize origin' );
$response = new WP_Error( 'offline' );
$mock = function ( $pre, $args, $url ) use ( &$response ) {
	meetcal_check( 'https://mcp.meetcal.ai/mcp' === $url && 0 === $args['redirection'] && 'POST' === $args['method'], 'Fixed registry only' );
	$rpc = json_decode( $args['body'], true );
	meetcal_check( 'find_booking_page' === $rpc['params']['name'] && 'meet.example.com' === $rpc['params']['arguments']['site'], 'Public lookup' );
	return $response;
};
add_filter( 'pre_http_request', $mock, 10, 3 );
meetcal_check( false === meetcal_is_registered( 'meet.example.com' ), 'Offline lookup fails closed' );
$response = array( 'response' => array( 'code' => 200 ), 'body' => 'bad json' );
meetcal_check( false === meetcal_is_registered( 'meet.example.com' ), 'Malformed lookup fails closed' );
foreach ( array( 'other.example.com', 'meet.example.com' ) as $site ) {
	$item = array( 'type' => 'text', 'text' => wp_json_encode( array( 'site' => $site, 'url' => 'https://meet.example.com/' ) ) );
	$response['body'] = wp_json_encode( array( 'jsonrpc' => '2.0', 'id' => 1, 'result' => array( 'isError' => false, 'content' => array( $item ) ) ) );
	$value = meetcal_is_registered( 'meet.example.com' );
	meetcal_check( ( 'meet.example.com' === $site ) === $value, 'Require exact site and URL match' );
}
remove_filter( 'pre_http_request', $mock );
update_option( 'meetcal_verified_calendar', 'meet.example.com' );
meetcal_check( str_contains( do_shortcode( '[meetcal]' ), 'https://meet.example.com/' ), 'Migrate verified calendar' );
$main = array( 'alias' => 'sales', 'host' => 'meet.example.com' );
$second = array( 'alias' => 'support', 'host' => 'help.example.com' );
$input = array( 'default' => 0, 'rows' => array( $main, $second ) );
$fixture = function ( $pre, $args ) {
	$site = json_decode( $args['body'], true )['params']['arguments']['site'];
	if ( 'help.example.com' !== $site ) {
		return new WP_Error( 'not-found' );
	}
	$item = array( 'type' => 'text', 'text' => wp_json_encode( array( 'site' => $site, 'url' => 'https://' . $site . '/' ) ) );
	return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( array( 'jsonrpc' => '2.0', 'id' => 1, 'result' => array( 'isError' => false, 'content' => array( $item ) ) ) ) );
};
add_filter( 'pre_http_request', $fixture, 10, 2 );
meetcal_check( meetcal_save_calendars( $input ) === $input, 'Verify two calendars' );
update_option( 'meetcal_calendars', $input );
foreach ( array( array( 'alias' => 'SALES', 'host' => 'meet.example.com' ), array( 'alias' => 'bad.com', 'host' => 'meet.example.com' ), array( 'alias' => 'unknown', 'host' => 'missing.example.com' ) ) as $bad ) {
	meetcal_check( meetcal_save_calendars( array( 'default' => 0, 'rows' => array( $main, $bad ) ) ) === $input, 'Reject invalid list atomically' );
}
remove_filter( 'pre_http_request', $fixture );
$chosen = do_shortcode( '[meetcal calendar="Support" duration="60" mode="inline"]' );
meetcal_check( 2 === substr_count( $chosen, 'https://help.example.com/?duration=60' ) && str_contains( $chosen, 'embed=1' ), 'Alias plus duration on frame and fallback link' );
meetcal_check( '' === do_shortcode( '[meetcal calendar="missing"]' ), 'Unknown alias stays empty' );
$remove = $input;
$remove['rows'][0]['remove'] = '1';
meetcal_check( $input === meetcal_save_calendars( $remove ), 'Require a replacement default' );
$remove['default'] = 1;
$updated = meetcal_save_calendars( $remove );
meetcal_check( 0 === $updated['default'] && array( $second ) === $updated['rows'], 'Reindex default on removal' );
update_option( 'meetcal_calendars', $updated );
meetcal_check( str_contains( do_shortcode( '[meetcal]' ), 'https://help.example.com/' ), 'Switch default' );
update_option( 'meetcal_calendars', meetcal_save_calendars( array( 'default' => 0, 'rows' => array() ) ) );
meetcal_check( '' === do_shortcode( '[meetcal]' ), 'Removing all calendars disables legacy fallback' );
update_option( 'meetcal_calendars', $input );
$link = do_shortcode( '[meetcal]' );
meetcal_check( str_contains( $link, 'href="https://meet.example.com/"' ) && str_contains( $link, 'Book a meeting' ) && ! str_contains( $link, 'iframe' ), 'Default link' );
meetcal_check( $link === do_shortcode( '[meetcal mode="other" duration="45"]' ), 'Ignore invalid mode and duration' );
$inline = do_shortcode( '[meetcal mode="inline" label="Call us"]' );
meetcal_check( str_contains( $inline, 'title="Call us"' ) && str_contains( $inline, '>Call us</a>' ) && str_contains( $inline, 'embed=1' ) && str_contains( $inline, 'mc_origin=' . rawurlencode( home_url() ) ), 'Embed and fallback' );
meetcal_check( str_contains( $inline, 'sandbox="allow-scripts allow-forms allow-same-origin"' ), 'Restrict frame permissions' );
$same = fn() => 'https://meet.example.com';
add_filter( 'home_url', $same );
meetcal_check( $link === do_shortcode( '[meetcal mode="inline"]' ), 'Same host falls back to link' );
remove_filter( 'home_url', $same );
$unsafe = meetcal_shortcode( array( 'mode' => 'inline', 'label' => '"><img src=x onerror=alert(1)>' ) );
meetcal_check( ! str_contains( $unsafe, '<img' ) && str_contains( $unsafe, '&quot;' ), 'Escape label' );
wp_set_current_user( 0 );
ob_start();
meetcal_settings_page();
meetcal_check( '' === ob_get_clean(), 'Hide settings from anonymous users' );
