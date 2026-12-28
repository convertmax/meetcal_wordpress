<?php
/** Disposable Docker site only. The public demo lookup still goes to MeetCal. */
defined( 'ABSPATH' ) || exit;
add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) {
		if ( 'https://mcp.meetcal.ai/mcp' !== $url || ! is_string( $args['body'] ) ) {
			return $pre;
		}
		$rpc = json_decode( $args['body'], true );
		if ( 'find_booking_page' !== ( $rpc['params']['name'] ?? null ) || 'sales.example.com' !== ( $rpc['params']['arguments']['site'] ?? null ) ) {
			return $pre;
		}
		$item = array( 'type' => 'text', 'text' => '{"site":"sales.example.com","url":"https://sales.example.com/"}' );
		$result = array( 'isError' => false, 'content' => array( $item ) );
		return array(
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'headers'  => array(),
			'cookies'  => array(),
			'body'     => wp_json_encode( array( 'jsonrpc' => '2.0', 'id' => 1, 'result' => $result ) ),
		);
	},
	10,
	3
);
