#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
base="http://127.0.0.1:${WP_PORT:-8896}"
docker compose up -d wordpress
curl --retry 30 --retry-connrefused --retry-delay 1 -fsS "$base/" >/dev/null
wp() { docker compose run --rm -T cli --url="$base" "$@"; }
wp core version
wp core is-installed || wp core install --url="$base" --title="Field Studio" --admin_user=localadmin --admin_password=localtest --admin_email=admin@example.com --skip-email
docker compose run --rm -T --entrypoint sh cli -ec 'php -l /project/meetcal.php && php -l /project/uninstall.php'
wp plugin install /project/dist/meetcal.zip --force --activate
wp eval-file /project/tests/check.php
page=$(wp post list --post_type=page --name=meetcal-test --field=ID)
if [ -z "$page" ]; then
  page=$(wp post create --post_type=page --post_status=publish --post_name=meetcal-test --post_title="Schedule a consultation" --porcelain)
fi
wp post update "$page" --post_content='<!-- wp:paragraph --><p>Choose a time to discuss your project with our team.</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p>[meetcal label="Schedule a call"]</p><!-- /wp:paragraph -->'
curl -fsS "$base/?page_id=$page" | grep -F 'class="meetcal-link" href="https://meet.example.com/"' >/dev/null
wp plugin uninstall meetcal --deactivate
wp eval 'if ( false !== get_option("meetcal_calendars") || false !== get_option("meetcal_verified_calendar") || false !== get_option("meetcal_calendar") ) WP_CLI::error("Stale option");'
wp plugin install /project/dist/meetcal.zip --activate
wp option update meetcal_verified_calendar meet.example.com
echo "PASS install, frontend, uninstall and reinstall. Preview $base/?page_id=$page"
if [ "${BROWSER:-0}" = 1 ]; then
  inline=$(wp post list --post_type=page --name=meetcal-inline --field=ID)
  if [ -z "$inline" ]; then
    inline=$(wp post create --post_type=page --post_status=publish --post_name=meetcal-inline --post_title="Book a meeting" --post_content='<!-- wp:shortcode -->[meetcal mode="inline"]<!-- /wp:shortcode -->' --porcelain)
  fi
  wp post update "$inline" --post_content='<!-- wp:shortcode -->[meetcal calendar="demo" mode="inline" duration="15"]<!-- /wp:shortcode -->'
  wp post update "$page" --post_content='<!-- wp:paragraph --><p>Choose a time to discuss your project with our team.</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p>[meetcal label="Schedule a call"]</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p>[meetcal calendar="demo" duration="15" label="Book a 15-minute demo"]</p><!-- /wp:paragraph -->'
  wp eval 'wp_mkdir_p(WPMU_PLUGIN_DIR); if (!copy("/project/tests/registry-fixture.php", WPMU_PLUGIN_DIR . "/meetcal-test-fixture.php")) WP_CLI::error("Fixture setup failed");'
  remove_fixture() {
    wp eval 'wp_delete_file(WPMU_PLUGIN_DIR . "/meetcal-test-fixture.php");'
  }
  trap remove_fixture EXIT
  node tests/browser.cjs "$page" "$inline"
  remove_fixture
  trap - EXIT
fi
if [ "${PLUGIN_CHECK:-0}" = 1 ]; then
  wp plugin is-installed plugin-check || wp plugin install plugin-check
  wp plugin activate plugin-check
  wp plugin check meetcal
fi
