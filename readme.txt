=== DoRoutes Booking ===
Contributors: rmrfsoftware
Tags: removals, booking, quote form, deposits, routing
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Take bookings on your WordPress website with your DoRoutes quote form, deposits and customer pages.

== Description ==

DoRoutes is software for removals, delivery and waste firms: quotes priced by real truck routes, day planning, drivers' app, invoicing and payments. This plugin puts your firm's DoRoutes booking journey on a page of your own WordPress website with the `[doroutes_booking]` shortcode: the quote form, the price, your customers' sign-in and quotes, accepting and signing, and paying a deposit. You run everything else in DoRoutes.

You need a DoRoutes account. The guide is at https://doroutes.com/guide/wordpress.

== External services ==

This plugin connects to the DoRoutes API at https://api.doroutes.com, run by rm-rf software ltd.

* When you save the settings, activate or deactivate the plugin, open its settings page or press Check now, your WordPress site sends DoRoutes your firm's slug, your API key, your website's addresses and the address of your booking page, to connect or disconnect your site, to check the DNS records that prove the website is yours, and to show whether it is connected.
* On the booking page, your visitor's browser loads the booking form from https://api.doroutes.com/booking/ and sends DoRoutes what the visitor enters (addresses, dates, items, name, email address, phone number) to price and book the job, and to take payment through your payment provider. Nothing a visitor enters passes through your WordPress site.

DoRoutes terms: https://doroutes.com/terms
DoRoutes privacy policy: https://doroutes.com/privacy

== Installation ==

1. Install and activate the plugin.
2. Fill in Settings → DoRoutes and save.
3. Add `[doroutes_booking]` to your booking page.

== Changelog ==

= 1.2.0 =
* The settings page shows the DoRoutes mark.

= 1.1.0 =
* The settings page shows the DNS record to add for each of your website's domains while DoRoutes waits for proof that the website is yours, with a Check now button.

= 1.0.0 =
* First release.
