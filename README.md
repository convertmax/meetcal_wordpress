# MeetCal for WordPress

Let visitors book a meeting from your WordPress site. Add a booking link or display a MeetCal calendar directly on a page so visitors can choose a time without leaving your site.

Connect calendars for sales, support, or individual team members, then choose which one to show with a shortcode. No API key is required.

[Visit MeetCal](https://meetcal.ai/) · [Privacy policy](https://www.convertmax.io/privacy/) · [Terms of service](https://www.convertmax.io/terms/)

## What you can do

- Add a booking link to a post, page, or block theme template.
- Embed a calendar with a booking link below it as a fallback.
- Save multiple calendars and choose a default.
- Use your own link text, such as “Schedule a demo.”
- Suggest a 15-, 30-, or 60-minute meeting when that length is available.

## Before you start

You need WordPress 6.0 or later, PHP 8.2 or later, and an active MeetCal booking calendar. Have your calendar hostname ready—for example, `meet.example.com`.

The plugin connects your site to MeetCal. Availability and appointments are handled by the booking service, not stored in WordPress.

## Install the plugin

1. In your WordPress dashboard, go to **Plugins → Add New Plugin → Upload Plugin**.
2. Select the installable `meetcal.zip` package and click **Install Now**.
3. Activate **MeetCal**.

The GitHub source archive is not the packaged `meetcal.zip`. If you are installing from source, see the [packaging instructions](CONTRIBUTING.md#build-the-plugin-package).

## Connect your calendars

1. Open **Settings → MeetCal** in your WordPress dashboard.
2. In the empty row, enter an **alias** and your **calendar hostname**. An alias is a short name you use in shortcodes, such as `sales` or `support`.
3. Select a default calendar and click **Save Changes**. MeetCal checks that each hostname belongs to an active public calendar.
4. To add another calendar, fill in the new empty row and save again.

Use a hostname such as `meet.example.com`, without a page path, port, or query string. Each alias must be unique, start with a letter, and contain no more than 40 letters, digits, hyphens, or underscores.

Your default calendar is used whenever a shortcode does not specify an alias.

![MeetCal settings with calendar aliases, a default calendar, and shortcodes](wporg-assets/screenshot-2.png)

## Add booking to a page

Open a post or page in the WordPress editor and add a **Shortcode** block. Paste one of the examples below, replacing `sales` or `support` with an alias you saved in Settings → MeetCal.

| What you want | Shortcode |
|---|---|
| Link to your default calendar | `[meetcal]` |
| Use your own link text | `[meetcal label="Schedule a call"]` |
| Link to a specific calendar | `[meetcal calendar="sales" label="Schedule a demo"]` |
| Suggest a 15-minute support call | `[meetcal calendar="support" duration="15"]` |
| Embed your default calendar | `[meetcal mode="inline"]` |
| Embed a sales calendar and suggest 30 minutes | `[meetcal calendar="sales" mode="inline" duration="30"]` |

The default link text is “Book a meeting.” Meeting lengths can be `15`, `30`, or `60` minutes. If the requested length is available, it is selected when the calendar opens. Visitors can change it. Leave out `duration` to use the calendar’s usual selection.

You can also add a Shortcode block to a block theme template in the Site Editor. Preview your page before publishing.

## Display the calendar inline

For visitors to book directly on your page, use `mode="inline"` and allow your WordPress site in MeetCal first.

- Add your exact website origin to the allowed origins in MeetCal—for example, `https://www.example.com`. Include `https://` or `http://` and any nonstandard port.
- Use a calendar hostname that differs from your WordPress site’s hostname. If they are the same, the plugin displays a booking link instead.
- If your site has a Content Security Policy, its `frame-src` rule must allow your calendar domain. Ask your site administrator or hosting provider if you need help with this setting.

Inline calendars include a fallback booking link below the calendar.

![An inline MeetCal calendar with a 15-minute meeting selected](wporg-assets/screenshot-1.png)

## Troubleshooting

### Nothing appears where I added the shortcode

Check that you have saved a calendar and selected a default. If your shortcode includes `calendar="sales"`, the alias must match a saved calendar. An unknown or removed alias displays nothing rather than sending visitors to a different calendar.

### My calendar will not save

Check the hostname format and make sure the MeetCal calendar is active and public. WordPress must be able to reach MeetCal to verify it. If any calendar cannot be verified, no changes are saved.

### The booking link works, but the inline calendar is blank

Check the allowed website origins in MeetCal and your site’s Content Security Policy. Make sure the allowed origin matches your site’s scheme, hostname, and port.

### I changed or removed a calendar alias

Update any shortcodes that use the old alias. If you remove your default calendar, choose another default before saving.

### I am upgrading from an older version

Calendars verified in version 1.0.1 carry over as `main` and remain the default. If you are upgrading directly from version 1.0.0, save your existing hostname again to verify it.

### What happens if I delete the plugin?

Deleting the plugin removes its calendar settings from this WordPress site. Remove the shortcodes from your pages separately. Your existing appointments remain in MeetCal.

## Privacy and the MeetCal service

MeetCal is operated by Convertmax. When you save settings, WordPress sends your calendar hostnames to MeetCal for verification. This also shares your server’s IP address. No guest data or API key is sent, and the plugin makes no background requests.

With a booking link, visitors connect to MeetCal when they follow the link. With an inline calendar, their browser can load MeetCal automatically and share their IP address, browser information, and your site origin. Booking details are sent to the service when visitors submit them.

WordPress stores your calendar aliases, hostnames, and default choice. Explain the booking service in your site’s privacy notice and obtain any required consent before loading an inline calendar. Use link mode if visitors should choose when to connect.

Read the [privacy policy](https://www.convertmax.io/privacy/), [terms of service](https://www.convertmax.io/terms/), and [full service disclosures](readme.txt).

## For developers

Build instructions, testing, PHP template examples, and release notes are in [CONTRIBUTING.md](CONTRIBUTING.md).

Licensed under [GPLv2 or later](LICENSE.txt).
