Online Ride Booking Plugin
=========================

A flexible ride booking and payment system for WordPress with Stripe and Google Maps integration.

== Installation ==
1. Upload the 'onlineridebooking' folder to your WordPress plugins directory.
2. Activate the plugin from the WordPress admin panel.

== Setup ==
- Go to 'Online Ride Booking' in the WordPress admin menu.
- Enter your Google Maps API key, Stripe keys, and set your ride pricing.

== Usage ==
- Add the shortcode [online_ride_booking_form] to any page or post to display the booking form.

== Features ==
- Admin settings for API keys and pricing
- Stripe payment integration
- Google Maps distance calculation
- Customizable fare and hourly rates
- Modern responsive design
- Real-time route preview
- Customizable form labels and styling
- Security features (nonce verification, input sanitization)

== Requirements ==
- WordPress 5.0 or higher
- PHP 7.4 or higher
- Google Maps API key
- Stripe account and API keys

== Security ==
- All inputs are properly sanitized
- Output is properly escaped
- Nonce verification for AJAX requests
- Configuration validation before form display

== Troubleshooting ==
- If the form doesn't appear, check that all required settings are configured
- Ensure your Google Maps API key has the necessary permissions
- Verify your Stripe keys are correct and active
- Check browser console for JavaScript errors