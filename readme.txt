=== MeetCal ===
Contributors: cbconvertmax
Tags: scheduling, appointments, calendar, booking, meetings
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add booking links and inline calendars for sales, support or individual team members. Choose a default and preselect meeting lengths with shortcodes.

== Description ==

Help visitors choose a time without leaving your WordPress page. Connect your [MeetCal](https://meetcal.ai/) calendars once, then use a short name like `sales` or `support` wherever you want visitors to book.

Administrators manage calendar destinations in Settings > MeetCal. Editors can choose a saved calendar, write their own link text and suggest a meeting length. You need an active MeetCal booking hostname for each destination. No API key is required.

= Add a booking link or calendar =

Insert a Shortcode block in a post, page or block theme template. Replace the aliases below with your own.

* `[meetcal]` links to your default calendar.
* `[meetcal calendar="sales" label="Schedule a demo"]` links to the sales calendar.
* `[meetcal calendar="support" duration="15"]` suggests a 15-minute support call.
* `[meetcal calendar="sales" mode="inline" duration="30"]` embeds scheduling and provides a fallback link.

Choose 15, 30 or 60 minutes. If available, that duration is selected when the calendar opens. Visitors can change it. Leave out duration to use the calendar's usual selection.

For a classic PHP theme template use `<?php echo do_shortcode( '[meetcal mode="inline"]' ); ?>`.

= External services =

MeetCal, operated by Convertmax, provides availability and processes bookings on your configured calendar domain. When an administrator saves settings, WordPress sends each configured hostname to https://mcp.meetcal.ai/mcp for an active calendar lookup. This also exposes the WordPress server IP address. No API key or guest data is sent for verification. The plugin makes no background requests. In link mode visitors connect when they follow the link. In inline mode the browser can load the calendar automatically, sending the visitor's IP address, browser information and your site origin. When visitors book, the service receives their selected time, contact details and any other answers they submit. WordPress stores aliases, hostnames and your default choice. Appointment details stay with the booking service.

Explain this service in your privacy notice and obtain any required consent before loading an embed. Use link mode if visitors should decide when to connect.

[Terms of service](https://www.convertmax.io/terms/) | [Privacy policy](https://www.convertmax.io/privacy/)

Source code: [https://github.com/convertmax/meetcal_wordpress](https://github.com/convertmax/meetcal_wordpress)

== Installation ==

1. Install and activate MeetCal from Plugins.
2. Open Settings > MeetCal. Enter an alias such as `sales` and your calendar hostname, for example `meet.example.com`. Save to verify it. Repeat in the empty row for each additional calendar and choose a default.
3. For inline scheduling, allow your exact WordPress site origin in MeetCal and permit the calendar domain in your site's frame-src policy.
4. Add a Shortcode block to a page, paste `[meetcal]` or `[meetcal mode="inline"]`, and preview before publishing.

== Frequently Asked Questions ==

= Why is the shortcode empty? =

Check the alias in Settings > MeetCal. An unknown or removed alias displays nothing, so a visitor cannot accidentally book with the default team. A shortcode without an alias uses the default.

= What happens to my existing links when I upgrade? =

Version 1.0.1 calendars keep working as the default under the alias `main`. If upgrading directly from 1.0.0, save the hostname once to verify it. Update any shortcodes that use an alias before renaming or removing it.

= Why does the link work but the frame is blank? =

Check the allowed website origins in MeetCal. Include the scheme and any nonstandard port. Check your site's content security policy as well.

= What happens when I delete the plugin? =

Deletion removes all calendar settings on this site. Remove the shortcodes from your pages separately. Existing appointments stay in MeetCal.

== Screenshots ==

1. Choose a time for a 15-minute meeting in the inline demo.
2. Manage calendar aliases, choose a default and copy shortcodes in Settings > MeetCal.
3. Offer links to separate calendars on one WordPress page.
4. Enter guest details after selecting a time in the demo.

== Changelog ==

= 1.1.0 =
* Added multiple verified calendars, a default calendar, alias selection and meeting duration presets.

= 1.0.1 =
* Verify calendar hostnames on save and sandbox inline scheduling. If upgrading from 1.0.0, save the existing hostname again to enable it.

= 1.0.0 =
* Added booking links, custom labels and inline scheduling.
