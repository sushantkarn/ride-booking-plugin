<?php
if (!defined('ABSPATH')) exit;

// Register settings menu
add_action('admin_menu', function() {
    add_menu_page(
        'Online Ride Booking',
        'Online Ride Booking',
        'manage_options',
        'orb-settings',
        'orb_render_settings_page',
        'dashicons-location-alt',
        56
    );
    // Explicit Settings submenu so users can access settings directly
    add_submenu_page(
        'orb-settings',
        'Settings',
        'Settings',
        'manage_options',
        'orb-settings',
        'orb_render_settings_page'
    );
});

// Register settings
add_action('admin_init', function() {
    register_setting('orb_settings_group', 'orb_map_api_key');
    register_setting('orb_settings_group', 'orb_stripe_publishable_key');
    register_setting('orb_settings_group', 'orb_stripe_secret_key');
    register_setting('orb_settings_group', 'orb_base_fare');
    register_setting('orb_settings_group', 'orb_per_mile');
    register_setting('orb_settings_group', 'orb_minimum_fare');
    register_setting('orb_settings_group', 'orb_hourly_rate');
    register_setting('orb_settings_group', 'orb_min_hours');
    register_setting('orb_settings_group', 'orb_currency');
});

// Register new settings
add_action('admin_init', function() {
    register_setting('orb_settings_group', 'orb_form_title');
    register_setting('orb_settings_group', 'orb_label_name');
    register_setting('orb_settings_group', 'orb_label_email');
    register_setting('orb_settings_group', 'orb_label_phone');
    register_setting('orb_settings_group', 'orb_label_pickup');
    register_setting('orb_settings_group', 'orb_label_dropoff');
    register_setting('orb_settings_group', 'orb_label_date');
    register_setting('orb_settings_group', 'orb_label_time');
    register_setting('orb_settings_group', 'orb_button_text');
    register_setting('orb_settings_group', 'orb_success_message');
    register_setting('orb_settings_group', 'orb_cancel_message');
});

// Register new appearance settings
add_action('admin_init', function() {
    register_setting('orb_settings_group', 'orb_primary_color');
    register_setting('orb_settings_group', 'orb_button_style');
    register_setting('orb_settings_group', 'orb_logo');
});
// Enqueue media uploader for logo
add_action('admin_enqueue_scripts', function($hook) {
    if ($hook === 'toplevel_page_orb-settings') {
        wp_enqueue_media();
        $script = '
        jQuery(document).ready(function($){
            $("#orb_logo_upload").on("click", function(e){
                e.preventDefault();
                var custom_uploader = wp.media({
                    title: "Select Logo",
                    button: { text: "Use this logo" },
                    multiple: false
                })
                .on("select", function() {
                    var attachment = custom_uploader.state().get("selection").first().toJSON();
                    $("#orb_logo").val(attachment.url);
                    $("#orb_logo_preview").html("<img src=\"" + attachment.url + "\" style=\"max-width:120px;max-height:60px;\">");
                })
                .open();
            });
        });
        ';
        wp_add_inline_script('jquery-core', $script);
    }
});

function orb_render_settings_page() {
    $missing = [];
    if (!get_option('orb_map_api_key')) $missing[] = 'Google Maps API Key';
    if (!get_option('orb_stripe_publishable_key')) $missing[] = 'Stripe Publishable Key';
    if (!get_option('orb_stripe_secret_key')) $missing[] = 'Stripe Secret Key';
    if (!get_option('orb_base_fare')) $missing[] = 'Base Fare';
    if (!get_option('orb_per_mile')) $missing[] = 'Per Mile Rate';
    if (!get_option('orb_minimum_fare')) $missing[] = 'Minimum Fare';
    $currency = strtoupper(trim((string) get_option('orb_currency')));
    ?>
    <div class="wrap orb-admin-wrap">
        <div class="orb-admin-header">
            <div class="orb-admin-title">
                <i class="dashicons dashicons-location-alt"></i>
                <h1>Online Ride Booking</h1>
            </div>
            <div class="orb-admin-subtitle">Configure your ride booking plugin settings</div>
        </div>
        
        <?php if (!empty($missing)) : ?>
            <div class="orb-admin-notice orb-notice-warning">
                <div class="orb-notice-icon">
                    <i class="dashicons dashicons-warning"></i>
                </div>
                <div class="orb-notice-content">
                    <h3>Configuration Required</h3>
                    <p>The following required fields are missing or empty:</p>
                    <ul>
                        <?php foreach ($missing as $field) echo '<li>' . esc_html($field) . '</li>'; ?>
                    </ul>
                    <p>Please fill in all required fields for the plugin to work correctly.</p>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="orb-admin-container">
            <form method="post" action="options.php" class="orb-admin-form">
                <?php settings_fields('orb_settings_group'); ?>
                
                <!-- API Keys Section -->
                <div class="orb-admin-section">
                    <div class="orb-section-header">
                        <div class="orb-section-icon">
                            <i class="dashicons dashicons-admin-network"></i>
                        </div>
                        <div class="orb-section-title">
                            <h2>API Configuration</h2>
                            <p>Connect your external services</p>
                        </div>
                    </div>
                    <div class="orb-section-content">
                        <div class="orb-form-grid">
                            <div class="orb-form-field">
                                <label for="orb_map_api_key" class="orb-field-label">
                                    <i class="dashicons dashicons-location"></i>
                                    Google Maps API Key
                                </label>
                                <input type="text" id="orb_map_api_key" name="orb_map_api_key" 
                                       value="<?php echo esc_attr(get_option('orb_map_api_key')); ?>" 
                                       class="orb-input" placeholder="Enter your Google Maps API key">
                                <div class="orb-field-help">
                                    Get your API key from <a href='https://console.cloud.google.com/' target='_blank'>Google Cloud Console</a>
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_stripe_publishable_key" class="orb-field-label">
                                    <i class="dashicons dashicons-admin-generic"></i>
                                    Stripe Publishable Key
                                </label>
                                <input type="text" id="orb_stripe_publishable_key" name="orb_stripe_publishable_key" 
                                       value="<?php echo esc_attr(get_option('orb_stripe_publishable_key')); ?>" 
                                       class="orb-input" placeholder="pk_test_...">
                                <div class="orb-field-help">
                                    Find this in your Stripe dashboard (starts with <code>pk_</code>)
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_stripe_secret_key" class="orb-field-label">
                                    <i class="dashicons dashicons-lock"></i>
                                    Stripe Secret Key
                                </label>
                                <input type="password" id="orb_stripe_secret_key" name="orb_stripe_secret_key" 
                                       value="<?php echo esc_attr(get_option('orb_stripe_secret_key')); ?>" 
                                       class="orb-input" placeholder="sk_test_...">
                                <div class="orb-field-help">
                                    Find this in your Stripe dashboard (starts with <code>sk_</code>). <strong>Keep this secret!</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Pricing Section -->
                <div class="orb-admin-section">
                    <div class="orb-section-header">
                        <div class="orb-section-icon">
                            <i class="dashicons dashicons-money-alt"></i>
                        </div>
                        <div class="orb-section-title">
                            <h2>Pricing Configuration</h2>
                            <p>Set your fare structure and rates</p>
                        </div>
                    </div>
                    <div class="orb-section-content">
                        <div class="orb-form-grid orb-grid-2">
                            <div class="orb-form-field orb-full-width">
                                <label for="orb_currency" class="orb-field-label">
                                    <i class="dashicons dashicons-admin-site-alt3"></i>
                                    Currency
                                </label>
                                <select id="orb_currency" name="orb_currency" class="orb-select">
                                    <option value="">Select Currency</option>
                                    <option value="USD" <?php selected(get_option('orb_currency'), 'USD'); ?>>USD - US Dollar</option>
                                    <option value="EUR" <?php selected(get_option('orb_currency'), 'EUR'); ?>>EUR - Euro</option>
                                    <option value="GBP" <?php selected(get_option('orb_currency'), 'GBP'); ?>>GBP - British Pound</option>
                                    <option value="CAD" <?php selected(get_option('orb_currency'), 'CAD'); ?>>CAD - Canadian Dollar</option>
                                    <option value="AUD" <?php selected(get_option('orb_currency'), 'AUD'); ?>>AUD - Australian Dollar</option>
                                    <option value="JPY" <?php selected(get_option('orb_currency'), 'JPY'); ?>>JPY - Japanese Yen</option>
                                    <option value="CHF" <?php selected(get_option('orb_currency'), 'CHF'); ?>>CHF - Swiss Franc</option>
                                    <option value="SEK" <?php selected(get_option('orb_currency'), 'SEK'); ?>>SEK - Swedish Krona</option>
                                    <option value="NOK" <?php selected(get_option('orb_currency'), 'NOK'); ?>>NOK - Norwegian Krone</option>
                                    <option value="DKK" <?php selected(get_option('orb_currency'), 'DKK'); ?>>DKK - Danish Krone</option>
                                    <option value="PLN" <?php selected(get_option('orb_currency'), 'PLN'); ?>>PLN - Polish Złoty</option>
                                    <option value="CZK" <?php selected(get_option('orb_currency'), 'CZK'); ?>>CZK - Czech Koruna</option>
                                    <option value="HUF" <?php selected(get_option('orb_currency'), 'HUF'); ?>>HUF - Hungarian Forint</option>
                                    <option value="BGN" <?php selected(get_option('orb_currency'), 'BGN'); ?>>BGN - Bulgarian Lev</option>
                                    <option value="RON" <?php selected(get_option('orb_currency'), 'RON'); ?>>RON - Romanian Leu</option>
                                    <option value="HRK" <?php selected(get_option('orb_currency'), 'HRK'); ?>>HRK - Croatian Kuna</option>
                                    <option value="RUB" <?php selected(get_option('orb_currency'), 'RUB'); ?>>RUB - Russian Ruble</option>
                                    <option value="TRY" <?php selected(get_option('orb_currency'), 'TRY'); ?>>TRY - Turkish Lira</option>
                                    <option value="BRL" <?php selected(get_option('orb_currency'), 'BRL'); ?>>BRL - Brazilian Real</option>
                                    <option value="MXN" <?php selected(get_option('orb_currency'), 'MXN'); ?>>MXN - Mexican Peso</option>
                                    <option value="ARS" <?php selected(get_option('orb_currency'), 'ARS'); ?>>ARS - Argentine Peso</option>
                                    <option value="CLP" <?php selected(get_option('orb_currency'), 'CLP'); ?>>CLP - Chilean Peso</option>
                                    <option value="COP" <?php selected(get_option('orb_currency'), 'COP'); ?>>COP - Colombian Peso</option>
                                    <option value="PEN" <?php selected(get_option('orb_currency'), 'PEN'); ?>>PEN - Peruvian Sol</option>
                                    <option value="UYU" <?php selected(get_option('orb_currency'), 'UYU'); ?>>UYU - Uruguayan Peso</option>
                                    <option value="VEF" <?php selected(get_option('orb_currency'), 'VEF'); ?>>VEF - Venezuelan Bolívar</option>
                                    <option value="INR" <?php selected(get_option('orb_currency'), 'INR'); ?>>INR - Indian Rupee</option>
                                    <option value="CNY" <?php selected(get_option('orb_currency'), 'CNY'); ?>>CNY - Chinese Yuan</option>
                                    <option value="HKD" <?php selected(get_option('orb_currency'), 'HKD'); ?>>HKD - Hong Kong Dollar</option>
                                    <option value="SGD" <?php selected(get_option('orb_currency'), 'SGD'); ?>>SGD - Singapore Dollar</option>
                                    <option value="KRW" <?php selected(get_option('orb_currency'), 'KRW'); ?>>KRW - South Korean Won</option>
                                    <option value="TWD" <?php selected(get_option('orb_currency'), 'TWD'); ?>>TWD - New Taiwan Dollar</option>
                                    <option value="THB" <?php selected(get_option('orb_currency'), 'THB'); ?>>THB - Thai Baht</option>
                                    <option value="MYR" <?php selected(get_option('orb_currency'), 'MYR'); ?>>MYR - Malaysian Ringgit</option>
                                    <option value="IDR" <?php selected(get_option('orb_currency'), 'IDR'); ?>>IDR - Indonesian Rupiah</option>
                                    <option value="PHP" <?php selected(get_option('orb_currency'), 'PHP'); ?>>PHP - Philippine Peso</option>
                                    <option value="VND" <?php selected(get_option('orb_currency'), 'VND'); ?>>VND - Vietnamese Dong</option>
                                    <option value="ZAR" <?php selected(get_option('orb_currency'), 'ZAR'); ?>>ZAR - South African Rand</option>
                                    <option value="EGP" <?php selected(get_option('orb_currency'), 'EGP'); ?>>EGP - Egyptian Pound</option>
                                    <option value="NGN" <?php selected(get_option('orb_currency'), 'NGN'); ?>>NGN - Nigerian Naira</option>
                                    <option value="KES" <?php selected(get_option('orb_currency'), 'KES'); ?>>KES - Kenyan Shilling</option>
                                    <option value="GHS" <?php selected(get_option('orb_currency'), 'GHS'); ?>>GHS - Ghanaian Cedi</option>
                                    <option value="MAD" <?php selected(get_option('orb_currency'), 'MAD'); ?>>MAD - Moroccan Dirham</option>
                                    <option value="ILS" <?php selected(get_option('orb_currency'), 'ILS'); ?>>ILS - Israeli Shekel</option>
                                    <option value="AED" <?php selected(get_option('orb_currency'), 'AED'); ?>>AED - UAE Dirham</option>
                                    <option value="SAR" <?php selected(get_option('orb_currency'), 'SAR'); ?>>SAR - Saudi Riyal</option>
                                    <option value="QAR" <?php selected(get_option('orb_currency'), 'QAR'); ?>>QAR - Qatari Riyal</option>
                                    <option value="KWD" <?php selected(get_option('orb_currency'), 'KWD'); ?>>KWD - Kuwaiti Dinar</option>
                                    <option value="BHD" <?php selected(get_option('orb_currency'), 'BHD'); ?>>BHD - Bahraini Dinar</option>
                                    <option value="OMR" <?php selected(get_option('orb_currency'), 'OMR'); ?>>OMR - Omani Rial</option>
                                    <option value="JOD" <?php selected(get_option('orb_currency'), 'JOD'); ?>>JOD - Jordanian Dinar</option>
                                    <option value="LBP" <?php selected(get_option('orb_currency'), 'LBP'); ?>>LBP - Lebanese Pound</option>
                                    <option value="NZD" <?php selected(get_option('orb_currency'), 'NZD'); ?>>NZD - New Zealand Dollar</option>
                                </select>
                                <div class="orb-field-help">
                                    Select your preferred currency for payments. All supported by Stripe.
                                </div>
                            </div>
                            <div class="orb-form-field">
                                <label for="orb_base_fare" class="orb-field-label">
                                    <i class="dashicons dashicons-money"></i>
                                    Base Fare
                                </label>
                                <input type="number" step="0.01" id="orb_base_fare" name="orb_base_fare" 
                                       value="<?php echo esc_attr(get_option('orb_base_fare')); ?>" 
                                       class="orb-input" placeholder="Enter base fare">
                                <div class="orb-field-help">
                                    Minimum fare for the first 10 miles
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_per_mile" class="orb-field-label">
                                    <i class="dashicons dashicons-chart-line"></i>
                                    Per Mile Rate
                                </label>
                                <input type="number" step="0.01" id="orb_per_mile" name="orb_per_mile" 
                                       value="<?php echo esc_attr(get_option('orb_per_mile')); ?>" 
                                       class="orb-input" placeholder="Enter per mile rate">
                                <div class="orb-field-help">
                                    Rate for each mile after the first 10 miles
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_minimum_fare" class="orb-field-label">
                                    <i class="dashicons dashicons-shield"></i>
                                    Minimum Fare
                                </label>
                                <input type="number" step="0.01" id="orb_minimum_fare" name="orb_minimum_fare" 
                                       value="<?php echo esc_attr(get_option('orb_minimum_fare')); ?>" 
                                       class="orb-input" placeholder="Enter minimum fare">
                                <div class="orb-field-help">
                                    The lowest fare a customer can be charged
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_hourly_rate" class="orb-field-label">
                                    <i class="dashicons dashicons-clock"></i>
                                    Hourly Rate
                                </label>
                                <input type="number" step="0.01" id="orb_hourly_rate" name="orb_hourly_rate" 
                                       value="<?php echo esc_attr(get_option('orb_hourly_rate')); ?>" 
                                       class="orb-input" placeholder="Enter hourly rate">
                                <div class="orb-field-help">
                                    For hourly bookings (e.g., tours)
                                </div>
                            </div>
                            
                            <div class="orb-form-field orb-full-width">
                                <label for="orb_min_hours" class="orb-field-label">
                                    <i class="dashicons dashicons-backup"></i>
                                    Minimum Hours (for Hourly)
                                </label>
                                <input type="number" step="1" id="orb_min_hours" name="orb_min_hours" 
                                       value="<?php echo esc_attr(get_option('orb_min_hours')); ?>" 
                                       class="orb-input" placeholder="Enter minimum hours">
                                <div class="orb-field-help">
                                    Minimum hours required for hourly bookings
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Form Customization Section -->
                <div class="orb-admin-section">
                    <div class="orb-section-header">
                        <div class="orb-section-icon">
                            <i class="dashicons dashicons-edit"></i>
                        </div>
                        <div class="orb-section-title">
                            <h2>Form Customization</h2>
                            <p>Customize field labels and messages</p>
                        </div>
                    </div>
                    <div class="orb-section-content">
                        <div class="orb-form-grid orb-grid-2">
                            <div class="orb-form-field">
                                <label for="orb_form_title" class="orb-field-label">
                                    <i class="dashicons dashicons-format-aside"></i>
                                    Form Title
                                </label>
                                <input type="text" id="orb_form_title" name="orb_form_title" 
                                       value="<?php echo esc_attr(get_option('orb_form_title')); ?>" 
                                       class="orb-input" placeholder="Enter form title">
                                <div class="orb-field-help">
                                    Heading shown at the top of the booking form
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_label_name" class="orb-field-label">
                                    <i class="dashicons dashicons-admin-users"></i>
                                    Name Label
                                </label>
                                <input type="text" id="orb_label_name" name="orb_label_name" 
                                       value="<?php echo esc_attr(get_option('orb_label_name')); ?>" 
                                       class="orb-input" placeholder="Enter name label">
                                <div class="orb-field-help">
                                    Label for the name field
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_label_email" class="orb-field-label">
                                    <i class="dashicons dashicons-email"></i>
                                    Email Label
                                </label>
                                <input type="text" id="orb_label_email" name="orb_label_email" 
                                       value="<?php echo esc_attr(get_option('orb_label_email')); ?>" 
                                       class="orb-input" placeholder="Enter email label">
                                <div class="orb-field-help">
                                    Label for the email field
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_label_phone" class="orb-field-label">
                                    <i class="dashicons dashicons-phone"></i>
                                    Phone Label
                                </label>
                                <input type="text" id="orb_label_phone" name="orb_label_phone" 
                                       value="<?php echo esc_attr(get_option('orb_label_phone')); ?>" 
                                       class="orb-input" placeholder="Enter phone label">
                                <div class="orb-field-help">
                                    Label for the phone field
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_label_pickup" class="orb-field-label">
                                    <i class="dashicons dashicons-location"></i>
                                    Pickup Address Label
                                </label>
                                <input type="text" id="orb_label_pickup" name="orb_label_pickup" 
                                       value="<?php echo esc_attr(get_option('orb_label_pickup')); ?>" 
                                       class="orb-input" placeholder="Enter pickup label">
                                <div class="orb-field-help">
                                    Label for the pickup address field
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_label_dropoff" class="orb-field-label">
                                    <i class="dashicons dashicons-location-alt"></i>
                                    Dropoff Address Label
                                </label>
                                <input type="text" id="orb_label_dropoff" name="orb_label_dropoff" 
                                       value="<?php echo esc_attr(get_option('orb_label_dropoff')); ?>" 
                                       class="orb-input" placeholder="Enter dropoff label">
                                <div class="orb-field-help">
                                    Label for the dropoff address field
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_label_date" class="orb-field-label">
                                    <i class="dashicons dashicons-calendar-alt"></i>
                                    Date Label
                                </label>
                                <input type="text" id="orb_label_date" name="orb_label_date" 
                                       value="<?php echo esc_attr(get_option('orb_label_date')); ?>" 
                                       class="orb-input" placeholder="Enter date label">
                                <div class="orb-field-help">
                                    Label for the date field
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_label_time" class="orb-field-label">
                                    <i class="dashicons dashicons-clock"></i>
                                    Time Label
                                </label>
                                <input type="text" id="orb_label_time" name="orb_label_time" 
                                       value="<?php echo esc_attr(get_option('orb_label_time')); ?>" 
                                       class="orb-input" placeholder="Enter time label">
                                <div class="orb-field-help">
                                    Label for the time field
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_button_text" class="orb-field-label">
                                    <i class="dashicons dashicons-button"></i>
                                    Button Text
                                </label>
                                <input type="text" id="orb_button_text" name="orb_button_text" 
                                       value="<?php echo esc_attr(get_option('orb_button_text')); ?>" 
                                       class="orb-input" placeholder="Enter button text">
                                <div class="orb-field-help">
                                    Text for the submit button
                                </div>
                            </div>
                            
                            <div class="orb-form-field orb-full-width">
                                <label for="orb_success_message" class="orb-field-label">
                                    <i class="dashicons dashicons-yes-alt"></i>
                                    Success Message
                                </label>
                                <input type="text" id="orb_success_message" name="orb_success_message" 
                                       value="<?php echo esc_attr(get_option('orb_success_message')); ?>" 
                                       class="orb-input" placeholder="Enter success message">
                                <div class="orb-field-help">
                                    Message shown after successful booking/payment
                                </div>
                            </div>
                            
                            <div class="orb-form-field orb-full-width">
                                <label for="orb_cancel_message" class="orb-field-label">
                                    <i class="dashicons dashicons-warning"></i>
                                    Cancel Message
                                </label>
                                <input type="text" id="orb_cancel_message" name="orb_cancel_message" 
                                       value="<?php echo esc_attr(get_option('orb_cancel_message')); ?>" 
                                       class="orb-input" placeholder="Enter cancel message">
                                <div class="orb-field-help">
                                    Message shown if the booking/payment is canceled
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Appearance Section -->
                <div class="orb-admin-section">
                    <div class="orb-section-header">
                        <div class="orb-section-icon">
                            <i class="dashicons dashicons-art"></i>
                        </div>
                        <div class="orb-section-title">
                            <h2>Appearance Settings</h2>
                            <p>Customize the visual appearance of your booking form</p>
                        </div>
                    </div>
                    <div class="orb-section-content">
                        <div class="orb-form-grid orb-grid-2">
                            <div class="orb-form-field">
                                <label for="orb_primary_color" class="orb-field-label">
                                    <i class="dashicons dashicons-admin-appearance"></i>
                                    Primary Color
                                </label>
                                <input type="color" id="orb_primary_color" name="orb_primary_color" 
                                       value="<?php echo esc_attr(get_option('orb_primary_color')); ?>" 
                                       class="orb-color-input">
                                <div class="orb-field-help">
                                    Primary color for buttons and highlights
                                </div>
                            </div>
                            
                            <div class="orb-form-field">
                                <label for="orb_button_style" class="orb-field-label">
                                    <i class="dashicons dashicons-button"></i>
                                    Button Style
                                </label>
                                <select id="orb_button_style" name="orb_button_style" class="orb-select">
                                    <?php $styles = ['solid' => 'Solid', 'outline' => 'Outline', 'rounded' => 'Rounded'];
                                    $current = get_option('orb_button_style');
                                    foreach ($styles as $val => $label) echo '<option value="' . esc_attr($val) . '"' . selected($current, $val, false) . '>' . esc_html($label) . '</option>'; ?>
                                </select>
                                <div class="orb-field-help">
                                    Choose the style for the main button
                                </div>
                            </div>
                            
                            <div class="orb-form-field orb-full-width">
                                <label for="orb_logo" class="orb-field-label">
                                    <i class="dashicons dashicons-format-image"></i>
                                    Logo
                                </label>
                                <div class="orb-logo-upload">
                                    <input type="text" id="orb_logo" name="orb_logo" 
                                           value="<?php echo esc_attr(get_option('orb_logo')); ?>" 
                                           class="orb-input" placeholder="Logo URL or upload below">
                                    <button type="button" class="orb-button orb-button-secondary" id="orb_logo_upload">Upload</button>
                                </div>
                                <div class="orb-field-help">
                                    Upload a logo to display above the booking form (optional)
                                </div>
                                <div id="orb_logo_preview" class="orb-logo-preview">
                                    <?php if ($logo = get_option('orb_logo')) echo '<img src="' . esc_url($logo) . '" style="max-width:120px;max-height:60px;">'; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Example Fare Calculation Section -->
                <div class="orb-admin-section orb-example-section">
                    <div class="orb-section-header">
                        <div class="orb-section-icon">
                            <i class="dashicons dashicons-calculator"></i>
                        </div>
                        <div class="orb-section-title">
                            <h2>Example Fare Calculation</h2>
                            <p>Preview how fares are calculated with your current settings</p>
                        </div>
                    </div>
                    <div class="orb-section-content">
                        <div class="orb-fare-examples">
                            <div class="orb-fare-item">
                                <div class="orb-fare-label">
                                    <i class="dashicons dashicons-money"></i>
                                    Base Fare
                                </div>
                                <div class="orb-fare-value"><?php echo esc_html(number_format((float)(get_option('orb_base_fare') ?: 0), 2)) . ($currency ? ' ' . esc_html($currency) : ''); ?></div>
                                <div class="orb-fare-desc">First 10 miles</div>
                            </div>
                            
                            <div class="orb-fare-item">
                                <div class="orb-fare-label">
                                    <i class="dashicons dashicons-chart-line"></i>
                                    Per Mile Rate
                                </div>
                                <div class="orb-fare-value"><?php echo esc_html(number_format((float)(get_option('orb_per_mile') ?: 0), 2)) . ($currency ? ' ' . esc_html($currency) : ''); ?></div>
                                <div class="orb-fare-desc">After 10 miles</div>
                            </div>
                            
                            <div class="orb-fare-item">
                                <div class="orb-fare-label">
                                    <i class="dashicons dashicons-shield"></i>
                                    Minimum Fare
                                </div>
                                <div class="orb-fare-value"><?php echo esc_html(number_format((float)(get_option('orb_minimum_fare') ?: 0), 2)) . ($currency ? ' ' . esc_html($currency) : ''); ?></div>
                                <div class="orb-fare-desc">Lowest charge</div>
                            </div>
                            
                            <div class="orb-fare-item orb-fare-example">
                                <div class="orb-fare-label">
                                    <i class="dashicons dashicons-location"></i>
                                    15-Mile Trip
                                </div>
                                <div class="orb-fare-value"><?php 
                                    $base_fare = floatval(get_option('orb_base_fare') ?: 0);
                                    $per_mile = floatval(get_option('orb_per_mile') ?: 0);
                                    $example = $base_fare + (5 * $per_mile);
                                    echo esc_html(number_format($example, 2)) . ($currency ? ' ' . esc_html($currency) : ''); 
                                ?></div>
                                <div class="orb-fare-desc">Example calculation</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Save Button -->
                <div class="orb-save-section">
                    <button type="submit" class="orb-button orb-button-primary orb-button-large">
                        <i class="dashicons dashicons-yes"></i>
                        Save Settings
                    </button>
                    <p class="orb-save-help">Changes will be applied to your booking form immediately after saving.</p>
                </div>
        </form>
    </div>
    
    <style>
    .orb-admin-wrap {
        max-width: 1200px;
        margin: 0;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }
    
    .orb-admin-header {
        background: #065ab8;
        color: white;
        padding: 2rem;
        border-radius: 2px;
        margin-bottom: 2rem;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    }
    
    .orb-admin-title {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 0.5rem;
    }
    
    .orb-admin-title h1 {
        color: white;
        margin: 0;
        font-size: 2rem;
        font-weight: 600;
    }
    
    .orb-admin-title i {
        font-size: 1.5rem;
    }
    
    .orb-admin-subtitle {
        margin: 0;
        opacity: 0.9;
        font-size: 1.1rem;
    }
    
    .orb-admin-notice {
        border-radius: 8px;
        padding: 1rem 1.5rem;
        margin-bottom: 2rem;
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
    }
    
    .orb-notice-warning {
        background: #fff3cd;
        border: 1px solid #ffeaa7;
    }
    
    .orb-notice-icon {
        color: #856404;
        font-size: 1.2rem;
        margin-top: 0.25rem;
    }
    
    .orb-notice-content h3 {
        margin: 0 0 0.5rem 0;
        color: #856404;
        font-size: 1.1rem;
    }
    
    .orb-notice-content p {
        margin: 0 0 0.5rem 0;
        color: #856404;
    }
    
    .orb-notice-content ul {
        margin: 0.5rem 0;
        padding-left: 1.5rem;
        color: #856404;
    }
    
    .orb-admin-container {
        max-width: 1200px;
        margin: 0;
    }
    
    .orb-admin-section {
        background: white;
        border-radius: 4px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        margin-bottom: 2rem;
        overflow: hidden;
        border: 4px solid #e1e5e9;
    }
    
    .orb-section-header {
        background: #f8f9fa;
        padding: 1.5rem 2rem;
        border-bottom: 1px solid #e1e5e9;
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .orb-section-icon {
        width: 48px;
        height: 48px;
        background: #065ab8;
        border-radius: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.2rem;
    }
    
    .orb-section-title h2 {
        margin: 0 0 0.25rem 0;
        font-size: 1.4rem;
        color: #2c3e50;
        font-weight: 600;
    }
    
    .orb-section-title p {
        margin: 0;
        color: #6c757d;
        font-size: 0.95rem;
    }
    
    .orb-section-content {
        padding: 2rem;
    }
    
    .orb-form-grid {
        display: grid;
        gap: 1.5rem;
    }
    
    .orb-grid-2 {
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    }
    
    .orb-form-field {
        display: flex;
        flex-direction: column;
    }
    
    .orb-full-width {
        grid-column: 1 / -1;
    }
    
    .orb-field-label {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 0.5rem;
        font-size: 0.95rem;
    }
    
    .orb-field-label i {
        color: #065ab8;
        font-size: 1rem;
    }
    
    .orb-input, .orb-textarea, .orb-select {
        padding: 0.75rem 1rem;
        border: 2px solid #e1e5e9;
        border-radius: 8px;
        font-size: 0.95rem;
        transition: all 0.2s ease;
        background: white;
    }
    
    .orb-input:focus, .orb-textarea:focus, .orb-select:focus {
        outline: none;
        border-color: #065ab8;
        box-shadow: 0 0 0 3px rgba(6, 90, 184, 0.1);
    }
    
    .orb-textarea {
        resize: vertical;
        min-height: 80px;
    }
    
    .orb-color-input {
        width: 60px;
        height: 40px;
        padding: 0;
        border: 2px solid #e1e5e9;
        border-radius: 8px;
        cursor: pointer;
    }
    
    .orb-field-help {
        margin-top: 0.5rem;
        font-size: 0.85rem;
        color: #6c757d;
        line-height: 1.4;
    }
    
    .orb-field-help a {
        color: #065ab8;
        text-decoration: none;
    }
    
    .orb-field-help a:hover {
        text-decoration: underline;
    }
    
    .orb-field-help code {
        background: #f8f9fa;
        padding: 0.2rem 0.4rem;
        border-radius: 4px;
        font-size: 0.8rem;
        border: 1px solid #e1e5e9;
    }
    
    .orb-logo-upload {
        display: flex;
        gap: 0.75rem;
        align-items: center;
    }
    
    .orb-logo-upload .orb-input {
        flex: 1;
    }
    
    .orb-logo-preview {
        margin-top: 1rem;
        padding: 1rem;
        background: #f8f9fa;
        border-radius: 8px;
        text-align: center;
        min-height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .orb-logo-preview img {
        max-width: 120px;
        max-height: 60px;
        border-radius: 4px;
    }
    
    .orb-example-section {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border: 2px dashed #dee2e6;
    }
    
    .orb-fare-examples {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }
    
    .orb-fare-item {
        background: white;
        padding: 1.5rem;
        border-radius: 8px;
        text-align: center;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        border: 1px solid #e1e5e9;
    }
    
    .orb-fare-example {
        background: #065ab8;
        color: white;
        border-color: #065ab8;
    }
    
    .orb-fare-label {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        font-weight: 600;
        margin-bottom: 0.75rem;
        font-size: 0.9rem;
    }
    
    .orb-fare-value {
        font-size: 1.8rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        color: #2c3e50;
    }
    
    .orb-fare-example .orb-fare-value {
        color: white;
    }
    
    .orb-fare-desc {
        font-size: 0.85rem;
        color: #6c757d;
    }
    
    .orb-fare-example .orb-fare-desc {
        color: rgba(255,255,255,0.9);
    }
    
    .orb-save-section {
        text-align: center;
        padding: 2rem;
        background: white;
        border-radius: 4px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        border: 4px solid #e1e5e9;
    }
    
    .orb-button {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1.5rem;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.2s ease;
        font-size: 0.95rem;
    }
    
    .orb-button-primary {
        background: #065ab8;
        color: white;
    }
    
    .orb-button-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(6, 90, 184, 0.3);
    }
    
    .orb-button-secondary {
        background: #6c757d;
        color: white;
    }
    
    .orb-button-secondary:hover {
        background: #5a6268;
    }
    
    .orb-button-large {
        padding: 1rem 2rem;
        font-size: 1.1rem;
    }
    
    .orb-save-help {
        margin: 1rem 0 0 0;
        color: #6c757d;
        font-size: 0.9rem;
    }
    
    @media (max-width: 768px) {
        .orb-admin-header {
            padding: 1.5rem;
        }
        
        .orb-admin-title h1 {
            font-size: 1.5rem;
        }
        
        .orb-section-content {
            padding: 1.5rem;
        }
        
        .orb-grid-2 {
            grid-template-columns: 1fr;
        }
        
        .orb-fare-examples {
            grid-template-columns: 1fr;
        }
        
        .orb-logo-upload {
            flex-direction: column;
            align-items: stretch;
        }
    }
    </style>
    <?php
}