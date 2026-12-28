<?php
/** Remove the local configuration when the plugin is deleted. */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'meetcal_calendar' );
delete_option( 'meetcal_verified_calendar' );
delete_option( 'meetcal_calendars' );
