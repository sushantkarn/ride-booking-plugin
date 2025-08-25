<?php
/*
Plugin Name: Online Ride Booking
Description: A flexible ride booking and payment system with Stripe and Google Maps integration. Admins can set API keys and pricing from the WP admin panel. Use the [online_ride_booking_form] shortcode to display the booking form.
Version: 1.0.0
Author: 
*/

if (!defined('ABSPATH')) exit;

// Define plugin path
if (!defined('ORB_PLUGIN_DIR')) {
    define('ORB_PLUGIN_DIR', plugin_dir_path(__FILE__));
}

// Include admin settings and frontend form
require_once ORB_PLUGIN_DIR . 'includes/orb-admin.php';
require_once ORB_PLUGIN_DIR . 'includes/orb-shortcode.php';

// Activation hook for default options
register_activation_hook(__FILE__, function() {
    add_option('orb_map_api_key', '');
    add_option('orb_stripe_publishable_key', '');
    add_option('orb_stripe_secret_key', '');
    add_option('orb_base_fare', '');
    add_option('orb_per_mile', '');
    add_option('orb_minimum_fare', '');
    add_option('orb_hourly_rate', '');
    add_option('orb_min_hours', '');
});

// Register Bookings custom post type for tracking orders
add_action('init', function() {
    $labels = [
        'name' => 'Bookings',
        'singular_name' => 'Booking',
        'menu_name' => 'Bookings',
        'add_new' => 'Add Booking',
        'add_new_item' => 'Add New Booking',
        'edit_item' => 'Edit Booking',
        'new_item' => 'New Booking',
        'view_item' => 'View Booking',
        'search_items' => 'Search Bookings',
        'not_found' => 'No bookings found',
        'not_found_in_trash' => 'No bookings found in Trash',
    ];

    register_post_type('orb_booking', [
        'labels' => $labels,
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => 'orb-settings',
        'supports' => ['title'],
        'capability_type' => 'post',
        'map_meta_cap' => true,
        'menu_icon' => 'dashicons-tickets-alt',
    ]);
});

// Admin columns for bookings list
add_filter('manage_orb_booking_posts_columns', function($columns) {
    return [
        'cb' => $columns['cb'] ?? '<input type="checkbox" />',
        'title' => 'Booking',
        'customer' => 'Customer',
        'route' => 'Route',
        'distance' => 'Distance',
        'fare' => 'Fare',
        'status' => 'Status',
        'date' => 'Date',
    ];
});

add_action('manage_orb_booking_posts_custom_column', function($column, $post_id) {
    if ($column === 'customer') {
        $name = get_post_meta($post_id, 'name', true);
        $email = get_post_meta($post_id, 'email', true);
        echo esc_html($name);
        if ($email) echo ' <span style="color:#6c757d">(' . esc_html($email) . ')</span>'; 
    } elseif ($column === 'route') {
        $pickup = get_post_meta($post_id, 'pickup_address', true);
        $dropoff = get_post_meta($post_id, 'dropoff_address', true);
        echo esc_html($pickup . ' → ' . $dropoff);
    } elseif ($column === 'distance') {
        $meters = (float) get_post_meta($post_id, 'distance_meters', true);
        $km = $meters / 1000.0;
        echo esc_html(number_format($km, 2)) . ' km';
    } elseif ($column === 'fare') {
        $fare = (float) get_post_meta($post_id, 'fare', true);
        $currency = get_post_meta($post_id, 'currency', true);
        echo esc_html(number_format($fare, 2)) . ($currency ? ' ' . esc_html($currency) : '');
    } elseif ($column === 'status') {
        $status = get_post_meta($post_id, 'status', true);
        echo esc_html($status ?: 'pending');
    }
}, 10, 2);

add_filter('manage_edit-orb_booking_sortable_columns', function($columns) {
    $columns['fare'] = 'fare';
    $columns['date'] = 'date';
    return $columns;
}); 