=== Travgo Flight ===
Contributors: travgo
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
Tags: travel, flight, booking, airline, tickets

A complete WordPress plugin integrating Orbis/Travgo Airline API for search, booking, management, and ticket printouts.

== Description ==

Travgo Flight connects your WordPress site to the Orbis/Travgo Airline API test environment. It implements full flows: search → price → sell → contacts → passengers → SSR/Seats → commit → issue → printout, plus reschedule, post-booking SSR/seat, void, refund, balance, and initial master-data. Includes REST endpoints, admin settings, shortcodes, and Gutenberg blocks.

== Getting Started ==

1. Activate the plugin.
2. Go to Settings → Travgo Flight. The page seeds test credentials; replace with your own when ready.
3. Click “Test Signin” to validate.
4. Create pages and add shortcodes:
   - [travgo_flight_search]
   - [travgo_flight_checkout]
   - [travgo_flight_manage]
   - [travgo_flight_printout]
   - [travgo_flight_debug] (admin only)
5. Use the search form (e.g., CGK → SIN) to verify results.

== Blocks ==

- Travgo Flight Search
- Travgo Flight Checkout
- Travgo Flight Manage

== Security ==

- Nonces on all POST requests.
- Cap checks for admin routes.
- Options sanitized via WordPress Settings API.

== Changelog ==

= 1.0.0 =
* Initial release.
