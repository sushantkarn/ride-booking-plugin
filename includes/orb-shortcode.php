<?php
if (!defined('ABSPATH')) exit;

add_shortcode('online_ride_booking_form', function($atts) {
    // Check for required settings
    $map_api_key = get_option('orb_map_api_key');
    $stripe_publishable_key = get_option('orb_stripe_publishable_key');
    $stripe_secret_key = get_option('orb_stripe_secret_key');
    $base_fare = get_option('orb_base_fare');
    $per_mile = get_option('orb_per_mile');
    $minimum_fare = get_option('orb_minimum_fare');
    $currency = strtoupper(trim((string) get_option('orb_currency')));
    
    // Show configuration message if required settings are missing
    if (empty($map_api_key) || empty($stripe_publishable_key) || empty($stripe_secret_key) || 
        empty($base_fare) || empty($per_mile) || empty($minimum_fare)) {
        return '<div style="padding: 20px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; text-align: center;">
            <h3>Plugin Configuration Required</h3>
            <p>Please configure the Online Ride Booking plugin settings in the WordPress admin panel before using this shortcode.</p>
            <p><strong>Required:</strong> Google Maps API Key, Stripe Keys, Base Fare, Per Mile Rate, and Minimum Fare</p>
        </div>';
    }
    
    $map_api_key = esc_attr($map_api_key);
    $base_fare = floatval($base_fare);
    $per_mile = floatval($per_mile);
    $minimum_fare = floatval($minimum_fare);
    $hourly_rate = floatval(get_option('orb_hourly_rate') ?: 0);
    $min_hours = intval(get_option('orb_min_hours') ?: 0);
    $currency = esc_html($currency);
    
    // Get customizable labels
    $form_title = get_option('orb_form_title') ?: 'Book Your Ride';
    $label_name = get_option('orb_label_name') ?: 'Full Name';
    $label_email = get_option('orb_label_email') ?: 'Email';
    $label_phone = get_option('orb_label_phone') ?: 'Phone';
    $label_pickup = get_option('orb_label_pickup') ?: 'Pickup Address';
    $label_dropoff = get_option('orb_label_dropoff') ?: 'Dropoff Address';
    $label_date = get_option('orb_label_date') ?: 'Pickup Date';
    $label_time = get_option('orb_label_time') ?: 'Pickup Time';
    $button_text = get_option('orb_button_text') ?: 'Book & Pay';
    $logo = get_option('orb_logo', '');
    $primary_color = get_option('orb_primary_color') ?: '#635bff';
    
    ob_start();
    ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script>
    if (typeof ajaxurl === 'undefined') {
        var ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
    }
    </script>
    
    <div class="orb-container">
        <?php if ($logo): ?>
        <div class="orb-logo">
            <img src="<?php echo esc_url($logo); ?>" alt="Logo" />
        </div>
        <?php endif; ?>
        
        <div class="orb-header">
            <h2 class="orb-title"><?php echo esc_html($form_title); ?></h2>
            <p class="orb-subtitle">Enter your trip details and we'll calculate the fare instantly</p>
        </div>
        
        <form id="orb-booking-form" class="orb-form" aria-label="Ride Booking Form">
            <!-- Personal Information Section -->
            <div class="orb-section">
                <h3 class="orb-section-title">
                    <i class="fas fa-user-circle"></i>
                    Personal Information
                </h3>
                <div class="orb-form-grid">
                    <div class="orb-input-group">
                        <label for="orb-name" class="orb-label"><?php echo esc_html($label_name); ?></label>
                        <div class="orb-input-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" id="orb-name" name="name" placeholder="Enter your full name" required autocomplete="name">
                        </div>
                    </div>
                    <div class="orb-input-group">
                        <label for="orb-email" class="orb-label"><?php echo esc_html($label_email); ?></label>
                        <div class="orb-input-wrapper">
                            <i class="fas fa-envelope"></i>
                            <input type="email" id="orb-email" name="email" placeholder="Enter your email" required autocomplete="email">
                        </div>
                    </div>
                    <div class="orb-input-group">
                        <label for="orb-phone" class="orb-label"><?php echo esc_html($label_phone); ?></label>
                        <div class="orb-input-wrapper">
                            <i class="fas fa-phone"></i>
                            <input type="tel" id="orb-phone" name="phone" placeholder="Enter your phone number" required autocomplete="tel">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Trip Details Section -->
            <div class="orb-section">
                <h3 class="orb-section-title">
                    <i class="fas fa-route"></i>
                    Trip Details
                </h3>
                <div class="orb-form-grid">
                    <div class="orb-input-group orb-full-width">
                        <label for="orb-pickup" class="orb-label"><?php echo esc_html($label_pickup); ?></label>
                        <div class="orb-input-wrapper">
                            <i class="fas fa-map-marker-alt pickup-icon"></i>
                            <input type="text" name="pickup_address" id="orb-pickup" placeholder="Enter pickup location" required autocomplete="off">
                        </div>
                    </div>
                    <div class="orb-input-group orb-full-width">
                        <label for="orb-dropoff" class="orb-label"><?php echo esc_html($label_dropoff); ?></label>
                        <div class="orb-input-wrapper">
                            <i class="fas fa-map-marker-alt dropoff-icon"></i>
                            <input type="text" name="dropoff_address" id="orb-dropoff" placeholder="Enter destination" required autocomplete="off">
                        </div>
                    </div>
                    <div class="orb-input-group">
                        <label for="orb-date" class="orb-label"><?php echo esc_html($label_date); ?></label>
                        <div class="orb-input-wrapper">
                            <i class="fas fa-calendar-alt"></i>
                            <input type="date" id="orb-date" name="pickup_date" required>
                        </div>
                    </div>
                    <div class="orb-input-group">
                        <label for="orb-time" class="orb-label"><?php echo esc_html($label_time); ?></label>
                        <div class="orb-input-wrapper">
                            <i class="fas fa-clock"></i>
                            <input type="time" id="orb-time" name="pickup_time" required>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Map Section -->
            <div class="orb-section">
                <h3 class="orb-section-title">
                    <i class="fas fa-map"></i>
                    Route Preview
                </h3>
                <div class="orb-map-container">
                    <div id="orb-map"></div>
                    <div class="orb-map-overlay" id="orb-map-loading">
                        <div class="orb-loading-spinner">
                            <i class="fas fa-spinner fa-spin"></i>
                            <p>Loading map...</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Summary Section -->
            <div id="orb-summary-section" class="orb-section" style="display:none;">
                <h3 class="orb-section-title">
                    <i class="fas fa-receipt"></i>
                    Trip Summary
                </h3>
                <div id="orb-summary-card" class="orb-summary-card"></div>
            </div>
            
            <input type="hidden" name="calculated_distance" id="orb-distance">
            <input type="hidden" name="calculated_fare" id="orb-fare">
            <input type="hidden" name="orb_nonce" value="<?php echo wp_create_nonce('orb_booking_nonce'); ?>">
            
            <!-- Submit Button -->
            <div class="orb-submit-section">
                <button type="submit" id="orb-submit" class="orb-submit-btn">
                    <span class="orb-btn-content">
                        <i class="fas fa-credit-card"></i>
                        <?php echo esc_html($button_text); ?>
                    </span>
                    <div class="orb-btn-loading" style="display:none;">
                        <i class="fas fa-spinner fa-spin"></i>
                        Processing...
                    </div>
                </button>
            </div>
            
            <div id="orb-message" class="orb-message" aria-live="polite" aria-atomic="true"></div>
        </form>
    </div>
    <script src="https://maps.googleapis.com/maps/api/js?key=<?php echo $map_api_key; ?>&libraries=places"></script>
    <script>
    let map, directionsService, directionsRenderer, pickupMarker, dropoffMarker, pickupAutocomplete, dropoffAutocomplete;
    let baseFare = <?php echo $base_fare ?: 0; ?>;
    let perMile = <?php echo $per_mile ?: 0; ?>;
    let minFare = <?php echo $minimum_fare ?: 0; ?>;
    let currency = '<?php echo $currency; ?>';
    let userLocation = null;
    
    function formatFare(fare) { return (fare || 0).toFixed(2) + (currency ? ' ' + currency : ''); }
    
    function getUserLocation() {
        return new Promise((resolve, reject) => {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        resolve({
                            lat: position.coords.latitude,
                            lng: position.coords.longitude
                        });
                    },
                    () => {
                        // Default to world center if geolocation fails
                        resolve({ lat: 40.7128, lng: -74.0060 }); // New York as fallback
                    }
                );
            } else {
                resolve({ lat: 40.7128, lng: -74.0060 }); // New York as fallback
            }
        });
    }
    
    async function initOrbMap() {
        // Hide loading overlay after map loads
        const loadingOverlay = document.getElementById('orb-map-loading');
        
        try {
            userLocation = await getUserLocation();
            
            map = new google.maps.Map(document.getElementById('orb-map'), {
                center: userLocation,
                zoom: 13,
                styles: [
                    {
                        featureType: 'poi',
                        elementType: 'labels',
                        stylers: [{ visibility: 'off' }]
                    }
                ],
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: false
            });
            
            // Add map loaded event listener for smooth animation
            google.maps.event.addListenerOnce(map, 'idle', function() {
                // Map is fully loaded, add subtle fade-in animation
                document.getElementById('orb-map').style.opacity = '0';
                setTimeout(() => {
                    document.getElementById('orb-map').style.transition = 'opacity 0.5s ease';
                    document.getElementById('orb-map').style.opacity = '1';
                }, 100);
            });
            
            directionsService = new google.maps.DirectionsService();
            directionsRenderer = new google.maps.DirectionsRenderer({ 
                suppressMarkers: true,
                polylineOptions: {
                    strokeColor: '<?php echo $primary_color; ?>',
                    strokeWeight: 4
                }
            });
            directionsRenderer.setMap(map);
            
            // Initialize markers but don't place them until addresses are selected
            pickupMarker = new google.maps.Marker({ 
                map: null, 
                draggable: true, 
                icon: {
                    url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                        <svg width="32" height="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="16" cy="16" r="12" fill="<?php echo $primary_color; ?>" stroke="white" stroke-width="3"/>
                            <text x="16" y="21" text-anchor="middle" fill="white" font-family="Arial" font-size="14" font-weight="bold">A</text>
                        </svg>
                    `),
                    scaledSize: new google.maps.Size(32, 32),
                    anchor: new google.maps.Point(16, 16)
                }
            });
            
            dropoffMarker = new google.maps.Marker({ 
                map: null, 
                draggable: true,
                icon: {
                    url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                        <svg width="32" height="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="16" cy="16" r="12" fill="#e74c3c" stroke="white" stroke-width="3"/>
                            <text x="16" y="21" text-anchor="middle" fill="white" font-family="Arial" font-size="14" font-weight="bold">B</text>
                        </svg>
                    `),
                    scaledSize: new google.maps.Size(32, 32),
                    anchor: new google.maps.Point(16, 16)
                }
            });
            
            const geocoder = new google.maps.Geocoder();
            
            function setAddressFromLatLng(marker, inputId) {
                geocoder.geocode({ location: marker.getPosition() }, (results, status) => {
                    if (status === 'OK' && results[0]) {
                        document.getElementById(inputId).value = results[0].formatted_address;
                    }
                });
            }
            
            pickupMarker.addListener('dragend', function() {
                setAddressFromLatLng(pickupMarker, 'orb-pickup');
                updateRouteAndFare();
            });
            
            dropoffMarker.addListener('dragend', function() {
                setAddressFromLatLng(dropoffMarker, 'orb-dropoff');
                updateRouteAndFare();
            });
            
            // Setup autocomplete with global scope
            pickupAutocomplete = new google.maps.places.Autocomplete(document.getElementById('orb-pickup'), {
                types: ['geocode']
            });
            dropoffAutocomplete = new google.maps.places.Autocomplete(document.getElementById('orb-dropoff'), {
                types: ['geocode']
            });
            
            pickupAutocomplete.addListener('place_changed', function() {
                const place = pickupAutocomplete.getPlace();
                if (place.geometry) {
                    // Animate marker removal if it exists
                    if (pickupMarker.getMap()) {
                        pickupMarker.setAnimation(google.maps.Animation.BOUNCE);
                        setTimeout(() => pickupMarker.setMap(null), 300);
                    }
                    
                    pickupMarker.setPosition(place.geometry.location);
                    pickupMarker.setMap(map);
                    pickupMarker.setAnimation(google.maps.Animation.DROP);
                    
                    // Stop animation after 1 second
                    setTimeout(() => {
                        if (pickupMarker) pickupMarker.setAnimation(null);
                    }, 1000);
                    
                    map.panTo(place.geometry.location);
                    document.getElementById('orb-pickup').value = place.formatted_address;
                    updateRouteAndFare();
                }
            });
            
            dropoffAutocomplete.addListener('place_changed', function() {
                const place = dropoffAutocomplete.getPlace();
                if (place.geometry) {
                    // Animate marker removal if it exists
                    if (dropoffMarker.getMap()) {
                        dropoffMarker.setAnimation(google.maps.Animation.BOUNCE);
                        setTimeout(() => dropoffMarker.setMap(null), 300);
                    }
                    
                    dropoffMarker.setPosition(place.geometry.location);
                    dropoffMarker.setMap(map);
                    dropoffMarker.setAnimation(google.maps.Animation.DROP);
                    
                    // Stop animation after 1 second
                    setTimeout(() => {
                        if (dropoffMarker) dropoffMarker.setAnimation(null);
                    }, 1000);
                    
                    map.panTo(place.geometry.location);
                    document.getElementById('orb-dropoff').value = place.formatted_address;
                    updateRouteAndFare();
                }
            });
            
            // Hide loading overlay
            if (loadingOverlay) {
                loadingOverlay.style.display = 'none';
            }
            
        } catch (error) {
            console.error('Error initializing map:', error);
            if (loadingOverlay) {
                loadingOverlay.innerHTML = '<div class="orb-loading-spinner"><i class="fas fa-exclamation-triangle"></i><p>Error loading map</p></div>';
            }
        }
    }
    function updateSummaryCard(leg, fare) {
        var pickup = document.getElementById('orb-pickup').value;
        var dropoff = document.getElementById('orb-dropoff').value;
        var distance = leg ? (leg.distance.text + ' (' + (leg.distance.value/1609.34).toFixed(2) + ' mi)') : '--';
        var duration = leg ? leg.duration.text : '--';
        var price = fare ? ('$' + parseFloat(fare).toFixed(2)) : '--';
        
        var html = `
            <div class="orb-summary-grid">
                <div class="orb-summary-item">
                    <div class="orb-summary-label">
                        <i class="fas fa-map-marker-alt pickup-icon"></i>
                        Pickup
                    </div>
                    <div class="orb-summary-value">${pickup || 'Not selected'}</div>
                </div>
                <div class="orb-summary-item">
                    <div class="orb-summary-label">
                        <i class="fas fa-map-marker-alt dropoff-icon"></i>
                        Destination
                    </div>
                    <div class="orb-summary-value">${dropoff || 'Not selected'}</div>
                </div>
                <div class="orb-summary-item">
                    <div class="orb-summary-label">
                        <i class="fas fa-route"></i>
                        Distance
                    </div>
                    <div class="orb-summary-value">${distance}</div>
                </div>
                <div class="orb-summary-item">
                    <div class="orb-summary-label">
                        <i class="fas fa-clock"></i>
                        Duration
                    </div>
                    <div class="orb-summary-value">${duration}</div>
                </div>
                <div class="orb-summary-total">
                    <div class="orb-summary-label">Total Fare</div>
                    <div class="orb-summary-price">${price}</div>
                </div>
            </div>
        `;
        
        var card = document.getElementById('orb-summary-card');
        var section = document.getElementById('orb-summary-section');
        card.innerHTML = html;
        
        if (pickup && dropoff && leg && fare) {
            section.style.display = 'block';
        } else {
            section.style.display = 'none';
        }
    }
    function updateRouteAndFare() {
        const origin = pickupMarker.getPosition();
        const destination = dropoffMarker.getPosition();
        if (!origin || !destination) return;
        directionsService.route({
            origin,
            destination,
            travelMode: google.maps.TravelMode.DRIVING
        }, function(response, status) {
            if (status === 'OK') {
                directionsRenderer.setDirections(response);
                const leg = response.routes[0].legs[0];
                const distanceMeters = leg.distance.value;
                const distanceMi = distanceMeters / 1609.34;
                let fare = 0;
                if (distanceMi <= 10) {
                    fare = baseFare;
                } else {
                    fare = baseFare + ((distanceMi - 10) * perMile);
                }
                fare = Math.max(fare, minFare);
                document.getElementById('orb-distance').value = distanceMeters;
                document.getElementById('orb-fare').value = fare.toFixed(2);
                updateSummaryCard(leg, fare);
            } else {
                document.getElementById('orb-distance').value = '';
                document.getElementById('orb-fare').value = '';
                updateSummaryCard(null, null);
            }
        });
    }
    window.addEventListener('DOMContentLoaded', function() {
        if (typeof google !== 'undefined') {
            initOrbMap();
        } else {
            setTimeout(() => {
                if (typeof google !== 'undefined') initOrbMap();
            }, 1000);
        }
    });
    // Also update summary on address input change and other relevant fields
    ['orb-pickup','orb-dropoff','pickup_date','pickup_time','phone','email','name'].forEach(function(id) {
        document.getElementById(id)?.addEventListener('input', function() {
            updateRouteAndFare();
        });
    });
    function showOrbMessage(type, msg) {
        var el = document.getElementById('orb-message');
        var iconClass = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle';
        var messageClass = type === 'success' ? 'orb-message-success' : 'orb-message-error';
        
        // Clear any existing message with fade out
        if (el.innerHTML) {
            el.style.opacity = '0';
            setTimeout(() => {
                el.innerHTML = `
                    <div class="orb-message-content ${messageClass}">
                        <i class="fas ${iconClass}"></i>
                        <span>${msg}</span>
                    </div>
                `;
                el.style.opacity = '1';
            }, 150);
        } else {
            el.innerHTML = `
                <div class="orb-message-content ${messageClass}">
                    <i class="fas ${iconClass}"></i>
                    <span>${msg}</span>
                </div>
            `;
        }
        
        // Auto-hide success messages after 5 seconds with fade out
        if (type === 'success') {
            setTimeout(() => {
                el.style.opacity = '0';
                setTimeout(() => {
                    el.innerHTML = '';
                    el.style.opacity = '1';
                }, 300);
            }, 5000);
        }
    }
    
    // Enhanced loading state management
    function setLoadingState(element, isLoading) {
        if (isLoading) {
            element.classList.add('orb-skeleton');
            element.style.pointerEvents = 'none';
        } else {
            element.classList.remove('orb-skeleton');
            element.style.pointerEvents = 'auto';
        }
    }
    
    // Add input validation with visual feedback
    function validateInput(input) {
        const value = input.value.trim();
        const isValid = value.length > 0;
        
        if (!isValid) {
            input.classList.add('orb-input-error');
            setTimeout(() => {
                input.classList.remove('orb-input-error');
            }, 500);
        }
        
        return isValid;
    }
    
    // Enhanced map loading with better feedback
    function showMapLoading() {
        const mapContainer = document.getElementById('orb-map');
        const loadingOverlay = document.getElementById('orb-map-loading');
        if (loadingOverlay) {
            loadingOverlay.style.display = 'flex';
            loadingOverlay.innerHTML = `
                <div class="orb-loading-spinner">
                    <i class="fas fa-map-marked-alt fa-spin"></i>
                    <div>Loading interactive map...</div>
                </div>
            `;
        }
    }
    
    function hideMapLoading() {
        const loadingOverlay = document.getElementById('orb-map-loading');
        if (loadingOverlay) {
            setTimeout(() => {
                loadingOverlay.style.opacity = '0';
                setTimeout(() => {
                    loadingOverlay.style.display = 'none';
                    loadingOverlay.style.opacity = '1';
                }, 300);
            }, 500);
        }
    }
    
    // Enhanced form submission handling with validation and animations
    document.getElementById('orb-booking-form').addEventListener('submit', function(e) {
        e.preventDefault();
        
        var form = this;
        var formData = new FormData(form);
        var submitBtn = document.getElementById('orb-submit');
        var btnContent = submitBtn.querySelector('.orb-btn-content');
        var btnLoading = submitBtn.querySelector('.orb-btn-loading');
        
        // Validate required fields with visual feedback
        const requiredFields = ['name', 'email', 'phone', 'orb-pickup', 'orb-dropoff', 'orb-date', 'orb-time'];
        let isValid = true;
        
        requiredFields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (field && !validateInput(field)) {
                isValid = false;
            }
        });
        
        if (!isValid) {
            showOrbMessage('error', 'Please fill in all required fields.');
            return;
        }
        
        // Check if route is calculated
        const distance = document.querySelector('input[name="calculated_distance"]');
        const fare = document.querySelector('input[name="calculated_fare"]');
        
        if (!distance || !fare || !distance.value || !fare.value) {
            showOrbMessage('error', 'Please select valid pickup and dropoff locations.');
            return;
        }
        
        // Show enhanced loading state with animation
        submitBtn.disabled = true;
        submitBtn.classList.add('orb-btn-loading-state');
        btnContent.style.display = 'none';
        btnLoading.style.display = 'flex';
        
        // Add loading skeleton to form
        const formSections = document.querySelectorAll('.orb-section');
        formSections.forEach(section => {
            setLoadingState(section, true);
        });
        
        // Clear previous messages with animation
        const messageEl = document.getElementById('orb-message');
        if (messageEl.innerHTML) {
            messageEl.style.opacity = '0';
            setTimeout(() => {
                messageEl.innerHTML = '';
                messageEl.style.opacity = '1';
            }, 200);
        }
        
        fetch(ajaxurl, {
            method: 'POST',
            credentials: 'same-origin',
            body: new URLSearchParams([...formData, ['action', 'orb_process_booking']])
        })
        .then(r => r.json())
        .then(data => {
            // Reset button and form states with animation
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.classList.remove('orb-btn-loading-state');
                btnContent.style.display = 'flex';
                btnLoading.style.display = 'none';
                
                // Remove loading skeleton from form
                formSections.forEach(section => {
                    setLoadingState(section, false);
                });
                
                if (data.success) {
                    showOrbMessage('success', data.message || 'Booking successful! Redirecting to payment...');
                    
                    // Add success animation to submit button
                    submitBtn.style.background = '#10b981';
                    submitBtn.innerHTML = '<i class="fas fa-check"></i> Success!';
                    
                    if (data.redirect) {
                        setTimeout(function() {
                            // Add page transition effect
                            document.body.style.opacity = '0';
                            document.body.style.transition = 'opacity 0.3s ease';
                            setTimeout(() => {
                                window.location.href = data.redirect;
                            }, 300);
                        }, 1500);
                    } else {
                        // Reset form with animation
                        setTimeout(() => {
                            form.reset();
                            // Reset map and summary with fade out
                            const summarySection = document.getElementById('orb-summary-section');
                            if (summarySection) {
                                summarySection.style.opacity = '0';
                                setTimeout(() => {
                                    summarySection.style.display = 'none';
                                    summarySection.style.opacity = '1';
                                }, 300);
                            }
                            
                            // Animate marker removal
                            if (pickupMarker) {
                                pickupMarker.setAnimation(google.maps.Animation.BOUNCE);
                                setTimeout(() => pickupMarker.setMap(null), 500);
                            }
                            if (dropoffMarker) {
                                dropoffMarker.setAnimation(google.maps.Animation.BOUNCE);
                                setTimeout(() => dropoffMarker.setMap(null), 500);
                            }
                            
                            // Clear directions with fade
                            directionsRenderer.setDirections({routes: []});
                            
                            // Reset submit button
                            setTimeout(() => {
                                submitBtn.style.background = '';
                                submitBtn.innerHTML = `
                                    <span class="orb-btn-content">
                                        <i class="fas fa-credit-card"></i>
                                        <?php echo esc_html($button_text); ?>
                                    </span>
                                    <span class="orb-btn-loading">
                                        <i class="fas fa-spinner fa-spin"></i>
                                        Processing...
                                    </span>
                                `;
                            }, 2000);
                        }, 1000);
                    }
                } else {
                    showOrbMessage('error', data.message || 'Booking failed. Please try again.');
                    
                    // Add error animation to submit button
                    submitBtn.style.background = '#ef4444';
                    setTimeout(() => {
                        submitBtn.style.background = '';
                    }, 2000);
                }
            }, 500); // Small delay for better UX
        })
        .catch((error) => {
            console.error('Booking error:', error);
            
            // Reset states with animation
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.classList.remove('orb-btn-loading-state');
                btnContent.style.display = 'flex';
                btnLoading.style.display = 'none';
                
                // Remove loading skeleton from form
                formSections.forEach(section => {
                    setLoadingState(section, false);
                });
                
                showOrbMessage('error', 'An error occurred. Please check your connection and try again.');
                
                // Add error animation to submit button
                submitBtn.style.background = '#ef4444';
                setTimeout(() => {
                    submitBtn.style.background = '';
                }, 2000);
            }, 500);
        });
    });
    
    // Add input event listeners for real-time validation feedback
    document.addEventListener('DOMContentLoaded', function() {
        const inputs = document.querySelectorAll('.orb-input-wrapper input');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                if (this.hasAttribute('required') && !this.value.trim()) {
                    this.classList.add('orb-input-error');
                    setTimeout(() => {
                        this.classList.remove('orb-input-error');
                    }, 3000);
                }
            });
            
            input.addEventListener('input', function() {
                if (this.classList.contains('orb-input-error') && this.value.trim()) {
                    this.classList.remove('orb-input-error');
                }
            });
        });
    });
    
    // Set minimum date to today
    document.getElementById('orb-date').min = new Date().toISOString().split('T')[0];
    </script>
    <style>
    :root {
        --orb-primary-color: <?php echo esc_attr($primary_color); ?>;
        --orb-primary-color-dark: #5046e5;
        --orb-border-radius: 4px;
        --orb-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        --orb-transition: all 0.2s ease;
    }
    
    .orb-container {
        max-width: 800px;
        margin: 0 auto;
        padding: 20px;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        background: #ffffff;
        border-radius: 4px;
        box-shadow: var(--orb-shadow);
        border: 1px solid #e5e7eb;
    }
    
    .orb-logo {
        text-align: center;
        margin-bottom: 16px;
    }
    
    .orb-logo img {
        max-height: 60px;
        width: auto;
    }
    
    .orb-header {
        text-align: center;
        margin-bottom: 32px;
        padding-bottom: 24px;
        border-bottom: 1px solid #f3f4f6;
    }
    
    .orb-title {
        font-size: 28px;
        font-weight: 700;
        color: #111827;
        margin: 0;
        line-height: 1.2;
    }
    
    .orb-subtitle {
        font-size: 16px;
        color: #6b7280;
        margin: 8px 0 0 0;
    }
    
    .orb-section {
        margin-bottom: 32px;
    }
    
    .orb-section-title {
        font-size: 18px;
        font-weight: 600;
        color: #374151;
        margin: 0 0 16px 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .orb-section-title i {
        color: var(--orb-primary-color);
        font-size: 20px;
    }
    
    .orb-form-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }
    
    @media (min-width: 640px) {
        .orb-form-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    .orb-full-width {
        grid-column: 1 / -1;
    }
    
    .orb-input-group {
        position: relative;
    }
    
    .orb-label {
        display: block;
        font-size: 14px;
        font-weight: 500;
        color: #374151;
        margin-bottom: 6px;
    }
    
    .orb-input-wrapper {
        position: relative;
        display: flex;
        align-items: center;
    }
    
    .orb-input-wrapper i {
        position: absolute;
        left: 16px;
        color: #9ca3af;
        z-index: 1;
        font-size: 16px;
    }
    
    .orb-input-wrapper i.pickup-icon {
        color: #10b981;
    }
    
    .orb-input-wrapper i.dropoff-icon {
        color: #ef4444;
    }
    
    .orb-input-wrapper input {
        width: 100%;
        padding: 12px 16px 12px 44px;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: 16px;
        transition: var(--orb-transition);
        background: #ffffff;
        box-sizing: border-box;
    }
    
    .orb-input-wrapper input:focus {
        outline: none;
        border-color: var(--orb-primary-color);
        box-shadow: 0 0 0 3px rgba(99, 91, 255, 0.1);
    }
    
    .orb-input-wrapper input:hover {
        border-color: #d1d5db;
    }
    
    /* Specific styling for time input to match other inputs */
    .orb-input-wrapper input[type="time"] {
        -webkit-appearance: none;
        -moz-appearance: textfield;
        appearance: none;
        background: #ffffff;
        color: #374151;
        font-family: inherit;
        cursor: pointer;
    }
    
    .orb-input-wrapper input[type="time"]::-webkit-calendar-picker-indicator {
        background: transparent;
        bottom: 0;
        color: transparent;
        cursor: pointer;
        height: auto;
        left: 0;
        position: absolute;
        right: 0;
        top: 0;
        width: auto;
    }
    
    .orb-input-wrapper input[type="time"]::-webkit-inner-spin-button,
    .orb-input-wrapper input[type="time"]::-webkit-clear-button {
        -webkit-appearance: none;
        display: none;
    }
    
    .orb-map-container {
        position: relative;
        margin: 24px 0;
        border-radius: var(--orb-border-radius);
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }
    
    #orb-map {
        width: 100%;
        height: 400px;
        border: none;
    }
    
    .orb-map-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.95);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10;
    }
    
    .orb-loading-spinner {
        text-align: center;
        color: #6b7280;
    }
    
    .orb-loading-spinner i {
        font-size: 24px;
        margin-bottom: 8px;
        display: block;
    }
    
    .orb-summary-card {
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border: 2px solid #e2e8f0;
        border-radius: var(--orb-border-radius);
        padding: 24px;
        margin: 24px 0;
    }
    
    .orb-summary-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }
    
    @media (min-width: 640px) {
        .orb-summary-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    .orb-summary-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 16px;
    }
    
    .orb-summary-label {
        font-size: 12px;
        font-weight: 500;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    
    .orb-summary-value {
        font-size: 14px;
        font-weight: 600;
        color: #1e293b;
        word-break: break-word;
    }
    
    .orb-summary-total {
        grid-column: 1 / -1;
        background: var(--orb-primary-color);
        color: #ffffff;
        padding: 20px;
        border-radius: 8px;
        text-align: center;
        margin-top: 16px;
    }
    
    .orb-summary-price {
        font-size: 24px;
        font-weight: 700;
    }
    
    .orb-submit-section {
        margin-top: 32px;
    }
    
    .orb-submit-btn {
        width: 100%;
        padding: 16px 24px;
        background: var(--orb-primary-color);
        color: #ffffff;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: var(--orb-transition);
        position: relative;
        overflow: hidden;
    }
    
    .orb-submit-btn:hover:not(:disabled) {
        background: var(--orb-primary-color-dark);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(99, 91, 255, 0.3);
    }
    
    .orb-submit-btn:disabled {
        background: #9ca3af;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }
    
    .orb-btn-content {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    
    .orb-btn-loading {
        display: none;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    
    .orb-message {
        margin: 16px 0;
    }
    
    .orb-message-content {
        padding: 16px 20px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-weight: 500;
        animation: slideIn 0.3s ease-out;
    }
    
    .orb-message-success {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }
    
    .orb-message-error {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
    
    /* Enhanced Animations and Loading States */
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes fadeIn {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
        }
    }
    
    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes pulse {
        0%, 100% {
            opacity: 1;
        }
        50% {
            opacity: 0.5;
        }
    }
    
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
    
    @keyframes shimmer {
        0% {
            background-position: -200px 0;
        }
        100% {
            background-position: calc(200px + 100%) 0;
        }
    }
    
    @keyframes bounce {
        0%, 20%, 53%, 80%, 100% {
            transform: translate3d(0, 0, 0);
        }
        40%, 43% {
            transform: translate3d(0, -8px, 0);
        }
        70% {
            transform: translate3d(0, -4px, 0);
        }
        90% {
            transform: translate3d(0, -2px, 0);
        }
    }
    
    .fa-spin {
        animation: spin 1s linear infinite;
    }
    
    /* Loading skeleton for form inputs */
    .orb-skeleton {
        background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
        background-size: 200px 100%;
        animation: shimmer 1.5s infinite;
        border-radius: 4px;
    }
    
    /* Enhanced input focus animations */
    .orb-input-wrapper {
        transition: var(--orb-transition);
    }
    
    .orb-input-wrapper:focus-within {
        transform: translateY(-1px);
    }
    
    .orb-input-wrapper input {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .orb-input-wrapper input:focus {
        transform: scale(1.02);
    }
    
    /* Animated sections */
    .orb-section {
        animation: slideUp 0.6s ease-out;
    }
    
    .orb-section:nth-child(1) { animation-delay: 0.1s; }
    .orb-section:nth-child(2) { animation-delay: 0.2s; }
    .orb-section:nth-child(3) { animation-delay: 0.3s; }
    .orb-section:nth-child(4) { animation-delay: 0.4s; }
    
    /* Map loading animation */
    .orb-map-loading {
        position: relative;
        overflow: hidden;
    }
    
    .orb-map-loading::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
        animation: shimmer 2s infinite;
        z-index: 1;
    }
    
    /* Summary card animations */
    .orb-summary-card {
        animation: slideUp 0.5s ease-out;
        transition: all 0.3s ease;
    }
    
    .orb-summary-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
    }
    
    .orb-summary-item {
        transition: all 0.2s ease;
    }
    
    .orb-summary-item:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    
    /* Button loading states */
    .orb-submit-btn {
        position: relative;
        overflow: hidden;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .orb-submit-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        transition: left 0.5s;
    }
    
    .orb-submit-btn:hover::before {
        left: 100%;
    }
    
    .orb-submit-btn:active {
        transform: scale(0.98);
    }
    
    /* Loading spinner enhancement */
    .orb-loading-spinner {
        animation: fadeIn 0.3s ease-in;
    }
    
    .orb-loading-spinner i {
        animation: spin 1s linear infinite, pulse 2s ease-in-out infinite;
    }
    
    /* Message animations */
    .orb-message-content {
        animation: slideIn 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .orb-message-success {
        animation: slideIn 0.4s cubic-bezier(0.4, 0, 0.2, 1), bounce 0.6s ease-in-out 0.4s;
    }
    
    /* Form validation animations */
    .orb-input-error {
        border-color: #ef4444 !important;
        /* Shake animation removed for better UX */
    }
    
    /* Stagger animation for form elements */
    .orb-input-group {
        animation: slideUp 0.5s ease-out;
    }
    
    .orb-input-group:nth-child(1) { animation-delay: 0.05s; }
    .orb-input-group:nth-child(2) { animation-delay: 0.1s; }
    .orb-input-group:nth-child(3) { animation-delay: 0.15s; }
    .orb-input-group:nth-child(4) { animation-delay: 0.2s; }
    .orb-input-group:nth-child(5) { animation-delay: 0.25s; }
    .orb-input-group:nth-child(6) { animation-delay: 0.3s; }
    
    /* Reduce motion for accessibility */
    @media (prefers-reduced-motion: reduce) {
        *,
        *::before,
        *::after {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
        }
        
        .orb-input-wrapper:focus-within,
        .orb-input-wrapper input:focus,
        .orb-summary-card:hover,
        .orb-summary-item:hover {
            transform: none;
        }
    }
    
    /* Enhanced Responsive Design */
    @media (max-width: 768px) {
        .orb-container {
            margin: 8px;
            padding: 16px;
            border-radius: 4px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.1);
        }
        
        .orb-title {
            font-size: 22px;
            line-height: 1.3;
        }
        
        .orb-subtitle {
            font-size: 14px;
        }
        
        .orb-section {
            margin-bottom: 20px;
        }
        
        .orb-section-title {
            font-size: 16px;
            margin-bottom: 12px;
        }
        
        .orb-form-grid {
            gap: 12px;
        }
        
        .orb-input-wrapper input {
            padding: 14px 16px 14px 44px;
            font-size: 16px; /* Prevents zoom on iOS */
            border-radius: 10px;
        }
        
        #orb-map {
            height: 280px;
        }
        
        .orb-summary-card {
            padding: 16px;
            margin: 16px 0;
        }
        
        .orb-summary-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }
        
        .orb-summary-item {
            padding: 12px;
        }
        
        .orb-summary-total {
            padding: 16px;
            margin-top: 12px;
        }
        
        .orb-summary-price {
            font-size: 20px;
        }
        
        .orb-submit-btn {
            padding: 18px 24px;
            font-size: 16px;
            border-radius: 10px;
            min-height: 54px; /* Touch-friendly size */
        }
        
        .orb-message-content {
            padding: 12px 16px;
            font-size: 14px;
        }
    }
    
    @media (max-width: 480px) {
        .orb-container {
            margin: 4px;
            padding: 12px;
            border-radius: 8px;
        }
        
        .orb-header {
            margin-bottom: 20px;
            padding-bottom: 16px;
        }
        
        .orb-title {
            font-size: 20px;
        }
        
        .orb-subtitle {
            font-size: 13px;
        }
        
        .orb-section {
            margin-bottom: 16px;
        }
        
        .orb-section-title {
            font-size: 15px;
            margin-bottom: 10px;
        }
        
        .orb-form-grid {
            gap: 10px;
        }
        
        .orb-input-wrapper input {
            padding: 16px 16px 16px 44px;
            font-size: 16px;
            border-radius: 8px;
        }
        
        .orb-label {
            font-size: 13px;
            margin-bottom: 4px;
        }
        
        #orb-map {
            height: 250px;
        }
        
        .orb-map-container {
            margin: 16px 0;
            border-radius: 8px;
        }
        
        .orb-summary-card {
            padding: 12px;
            margin: 12px 0;
            border-radius: 8px;
        }
        
        .orb-summary-item {
            padding: 10px;
        }
        
        .orb-summary-label {
            font-size: 11px;
        }
        
        .orb-summary-value {
            font-size: 13px;
        }
        
        .orb-summary-total {
            padding: 14px;
            margin-top: 10px;
        }
        
        .orb-summary-price {
            font-size: 18px;
        }
        
        .orb-submit-btn {
            padding: 20px 24px;
            font-size: 16px;
            border-radius: 8px;
            min-height: 56px;
        }
        
        .orb-message-content {
            padding: 10px 14px;
            font-size: 13px;
            border-radius: 6px;
        }
    }
    
    /* Touch and interaction improvements */
    @media (hover: none) and (pointer: coarse) {
        .orb-input-wrapper input:hover {
            border-color: #e5e7eb; /* Remove hover effects on touch devices */
        }
        
        .orb-submit-btn:hover:not(:disabled) {
            transform: none;
            box-shadow: 0 2px 8px rgba(99, 91, 255, 0.2);
        }
    }
    
    /* Landscape orientation adjustments */
    @media (max-width: 768px) and (orientation: landscape) {
        #orb-map {
            height: 200px;
        }
        
        .orb-container {
            padding: 12px;
        }
        
        .orb-header {
            margin-bottom: 16px;
            padding-bottom: 12px;
        }
        
        .orb-section {
            margin-bottom: 16px;
        }
    }
    
    /* High DPI displays */
    @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
        .orb-container {
            border-width: 0.5px;
        }
        
        .orb-input-wrapper input {
            border-width: 1px;
        }
    }
    </style>
    <?php
    return ob_get_clean();
});

// AJAX handler for booking and Stripe payment
add_action('wp_ajax_orb_process_booking', 'orb_process_booking');
add_action('wp_ajax_nopriv_orb_process_booking', 'orb_process_booking');
function orb_process_booking() {
    // Verify nonce for security
    if (!wp_verify_nonce($_POST['orb_nonce'] ?? '', 'orb_booking_nonce')) {
        wp_send_json([ 'success' => false, 'message' => 'Security check failed. Please refresh the page and try again.' ]);
    }
    
    // Check for required plugin settings
    $stripe_secret_key = get_option('orb_stripe_secret_key');
    if (empty($stripe_secret_key)) {
        wp_send_json([ 'success' => false, 'message' => 'Plugin not configured. Please set up Stripe API keys in the admin panel.' ]);
    }
    $currency = strtoupper(trim((string) get_option('orb_currency')));
    
    // Validate and sanitize input
    $name = sanitize_text_field($_POST['name'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $phone = sanitize_text_field($_POST['phone'] ?? '');
    $pickup_address = sanitize_text_field($_POST['pickup_address'] ?? '');
    $dropoff_address = sanitize_text_field($_POST['dropoff_address'] ?? '');
    $pickup_date = sanitize_text_field($_POST['pickup_date'] ?? '');
    $pickup_time = sanitize_text_field($_POST['pickup_time'] ?? '');
    $distance = floatval($_POST['calculated_distance'] ?? 0);
    $fare = floatval($_POST['calculated_fare'] ?? 0);
    if (!$name || !$email || !$phone || !$pickup_address || !$dropoff_address || !$pickup_date || !$pickup_time || $distance <= 0 || $fare <= 0) {
        wp_send_json([ 'success' => false, 'message' => 'Please fill all fields and select valid locations.' ]);
    }
    
    // Create a pending booking record
    $post_id = wp_insert_post([
        'post_type' => 'orb_booking',
        'post_status' => 'publish',
        'post_title' => wp_trim_words($pickup_address, 4, '') . ' → ' . wp_trim_words($dropoff_address, 4, ''),
    ], true);
    if (!is_wp_error($post_id)) {
        update_post_meta($post_id, 'name', $name);
        update_post_meta($post_id, 'email', $email);
        update_post_meta($post_id, 'phone', $phone);
        update_post_meta($post_id, 'pickup_address', $pickup_address);
        update_post_meta($post_id, 'dropoff_address', $dropoff_address);
        update_post_meta($post_id, 'pickup_date', $pickup_date);
        update_post_meta($post_id, 'pickup_time', $pickup_time);
        update_post_meta($post_id, 'distance_meters', $distance);
        update_post_meta($post_id, 'fare', $fare);
        if ($currency) update_post_meta($post_id, 'currency', $currency);
        update_post_meta($post_id, 'status', 'pending');
    }
    
    // Stripe integration
    require_once ORB_PLUGIN_DIR . 'stripe-php/init.php';
    \Stripe\Stripe::setApiKey($stripe_secret_key);
    try {
        $session = \Stripe\Checkout\Session::create([
            'payment_method_types' => ['card'],
            'customer_email' => $email,
            'line_items' => [[
                'price_data' => [
                    'currency' => $currency ? strtolower($currency) : 'usd',
                    'product_data' => [
                        'name' => 'Ride Booking',
                        'description' => 'Pickup: ' . $pickup_address . ' | Dropoff: ' . $dropoff_address,
                    ],
                    'unit_amount' => round($fare * 100),
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'success_url' => home_url('/?orb_success=1'),
            'cancel_url' => home_url('/?orb_cancel=1'),
            'metadata' => [
                'booking_post_id' => isset($post_id) && !is_wp_error($post_id) ? $post_id : 0,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'pickup_address' => $pickup_address,
                'dropoff_address' => $dropoff_address,
                'pickup_date' => $pickup_date,
                'pickup_time' => $pickup_time,
                'distance_meters' => $distance,
                'fare' => $fare,
                'currency' => $currency,
            ],
        ]);
        if (!is_wp_error($post_id)) {
            update_post_meta($post_id, 'stripe_session_id', $session->id);
        }
        wp_send_json([ 'success' => true, 'message' => 'Redirecting to payment...', 'redirect' => $session->url ]);
    } catch (Exception $e) {
        if (!is_wp_error($post_id)) {
            update_post_meta($post_id, 'status', 'failed');
            update_post_meta($post_id, 'error', $e->getMessage());
        }
        wp_send_json([ 'success' => false, 'message' => 'Stripe error: ' . $e->getMessage() ]);
    }
}