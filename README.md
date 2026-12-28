# MeetCal for WordPress

Public source: [https://github.com/convertmax/meetcal_wordpress](https://github.com/convertmax/meetcal_wordpress)

The plugin uses the hosted calendar's HTTPS booking page and its embed=1 and mc_origin parameters. It never loads a remote script, forwards marketing parameters or uses API keys. See readme.txt for configuration and service disclosures.

## Insert the scheduler

In Settings → MeetCal, enter an alias and a calendar hostname in the empty row. Save and repeat for additional calendars. Choose one default. Previous verified calendars carry over as `main`. Unverified 1.0.0 hostnames require a save. The server calls only MeetCal’s public find_booking_page tool at save time. Verification confirms an active public calendar at that moment. It does not establish ownership or monitor subsequent domain changes.

Add a Shortcode block in the page editor or the Site Editor's template. Use `[meetcal mode="inline"]` for scheduling, `[meetcal]` for a link or `[meetcal label="Schedule a call"]` for custom text. Use `[meetcal calendar="sales" duration="15" mode="inline"]` to preselect 15 minutes. The other presets are 30 and 60. A missing alias produces no output. A classic PHP template can use the same shortcode.

```php
<?php
if ( shortcode_exists( 'meetcal' ) ) {
    echo do_shortcode( '[meetcal mode="inline"]' );
}
?>
```

Inline scheduling requires a separate calendar hostname, an allowed parent origin and frame-src permission. The sandbox grants scripts, forms and same-origin access for the calendar's own API. Same-host calendars render only a link.

## Local verification

Use Docker Compose v2, curl, Make and Python 3. Run these commands only against the dedicated test projects. The tests change options and uninstall and reinstall the plugin.

- `make package` builds dist/meetcal.zip from four allowlisted files. The build compares metadata and rejects common credential patterns.
- `make test` starts MariaDB and WordPress at http://127.0.0.1:8896, installs the ZIP and checks PHP syntax, validation, permissions, shortcode behavior, rendered HTML and uninstall cleanup.
- `make check` also downloads and runs WordPress Plugin Check.
- `make test-beta` runs the integration suite in a separate project on port 8897. The beta tag may point to a release candidate or stable version. Check the printed version.
- Run `npm ci` and `npx playwright install chromium` before `make browser`. Chromium exercises the real settings form and visitor page while blocking external connections. The WordPress server checks demo.meetcal.ai and a negative fixture against the public registry. A temporary test-only registry response supplies sales.example.com on the Docker site. It is removed after the browser run and excluded from both ZIPs. Use `make screenshots` for settings and link captures. To include the inline screenshot and a simulated booking, start `npm run dev -- --port 8801` from the sibling meetcal checkout in local demo mode and run `LOCAL_BOOKING=1 make screenshots` here. Playwright maps the WordPress page to an allowed demo origin and routes calendar requests to loopback.
- `make down` stops the stable site. `make clean` removes **both test stacks and their databases**. Use fresh volumes when changing the WordPress image.

The disposable administrator is localadmin with password localtest. Keep the test servers bound to loopback.

## Release checklist

1. Confirm the submitting WordPress.org account, contributor handle, branding rights and slug. The plugin credits cbconvertmax and requests the meetcal slug. Keep the plugin header, stable tag and changelog in sync.
2. Run the checks above. Validate readme.txt at https://wordpress.org/plugins/developers/readme-validator/ and verify the service links.
3. On an HTTPS staging site allowed in MeetCal, use a verified hostname. Test both shortcodes on desktop and mobile. Confirm availability loads and the fallback link works. Only complete a booking with a dedicated test calendar.
4. Submit dist/meetcal.zip at https://wordpress.org/plugins/developers/add/ and provide a working review calendar. After approval, publish the ZIP contents in trunk and the matching version tag. Copy wporg-assets images separately to the top-level SVN assets directory.

The icons and banners use the existing MeetCal brand artwork. Test fixtures, screenshots and development tools stay outside the upload.

## Directory artwork

Run `make release` to validate image sizes and screenshot numbering, then build both archives. Only dist/meetcal.zip is installable. The separate dist/meetcal-wporg-assets.zip contains the SVN assets directory with normal and high-density icons and banners, plus four numbered screenshots corresponding to readme.txt. Extract it at the approved plugin SVN root. Check the rendered screenshots after each capture.
