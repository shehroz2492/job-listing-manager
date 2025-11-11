<?php
if ( ! defined('ABSPATH') ) exit;

// Enqueue CSS for the location filter shortcode
function cjp_enqueue_filter_css() {
    global $post;

    if ( isset($post->post_content) && has_shortcode($post->post_content, 'job_location_filter') ) {
        wp_enqueue_style(
            'cjp-job-filter-style',
            plugin_dir_url(__FILE__) . 'assets/style.css',
            array(),
            file_exists(plugin_dir_path(__FILE__) . 'assets/style.css') ? filemtime(plugin_dir_path(__FILE__) . 'assets/style.css') : false
        );
    }
}
add_action('wp_enqueue_scripts', 'cjp_enqueue_filter_css');

// Shortcode: Location filter with dynamic Clear button
function cjp_location_filter_shortcode($atts) {
    ob_start(); ?>
    
    <div class="cjp-job-location-filter">
        <input type="text" id="cjp-location-input" placeholder="Enter location for job search" value="<?php echo isset($_GET['location']) ? esc_attr($_GET['location']) : ''; ?>" />
        <button type="button" id="cjp-location-search-btn">Search</button>
        <button type="button" id="cjp-location-clear-btn" style="display:none;">Clear</button>
    </div>

    <script>
    jQuery(document).ready(function($){
        var $input = $('#cjp-location-input');
        var $clear = $('#cjp-location-clear-btn');

        // Show/hide clear button based on input
        function toggleClear() {
            if($input.val().trim() !== '') {
                $clear.show();
            } else {
                $clear.hide();
            }
        }

        toggleClear(); // initial check if input has prefilled value

        $input.on('input', toggleClear);

        // Search button
        $('#cjp-location-search-btn').on('click', function(){
            var location = $input.val().trim();
            if(location === '') {
                alert('Please enter a location');
                return;
            }
            var currentURL = window.location.href.split('?')[0];
            window.location.href = currentURL + '?location=' + encodeURIComponent(location);
        });

        // Clear button
        $clear.on('click', function(){
            $input.val('');
            toggleClear();
            var currentURL = window.location.href.split('?')[0];
            window.location.href = currentURL; // reload page without query
        });
    });
    </script>

    <?php
    return ob_get_clean();
}
add_shortcode('job_location_filter', 'cjp_location_filter_shortcode');


// Region ke hisab se cities ka mapping
function cjp_get_region_cities_map() {
    return array(
        'metro-atlanta-surrounding-areas' => array(
            'Atlanta', 'Marietta', 'Sandy Springs', 'Roswell', 'Alpharetta', 'Decatur',
            'Smyrna', 'Lawrenceville', 'Stone Mountain', 'Douglasville', 'Kennesaw',
            'Tucker', 'Conyers'
        ),
        'south-metro-west-georgia' => array(
            'Newnan', 'Peachtree City', 'Fayetteville', 'Carrollton', 'LaGrange',
            'Griffin', 'Thomaston', 'Villa Rica'
        ),
        'northeast-georgia' => array(
            'Athens', 'Gainesville', 'Toccoa', 'Commerce', 'Dahlonega', 'Clarkesville',
            'Cleveland', 'Cornelia', 'Hartwell', 'Winder', 'Jefferson'
        ),
        'central-georgia' => array(
            'Macon', 'Warner Robins', 'Milledgeville', 'Dublin', 'Forsyth',
            'Perry', 'Byron', 'Gray'
        )
    );
}

// AJAX handler - Region ke hisab se cities return kare
function cjp_get_cities_by_region() {
    check_ajax_referer('cjp_filter_nonce', 'nonce');
    
    $region = isset($_POST['region']) ? sanitize_text_field($_POST['region']) : '';
    
    if(empty($region)) {
        wp_send_json_success(array('cities' => array()));
        return;
    }
    
    $region_cities_map = cjp_get_region_cities_map();
    
    $cities = isset($region_cities_map[$region]) ? $region_cities_map[$region] : array();
    
    wp_send_json_success(array('cities' => $cities));
}
add_action('wp_ajax_cjp_get_cities', 'cjp_get_cities_by_region');
add_action('wp_ajax_nopriv_cjp_get_cities', 'cjp_get_cities_by_region');


// Shortcode: Advanced Job Filter
function cjp_advanced_job_filter_shortcode($atts) {
    // Get all job codes (from CPT meta)
    $jobs = get_posts(array(
        'post_type' => 'job',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ));
    $codes = array();
    foreach($jobs as $job){
        $code = get_post_meta($job->ID, '_job_code', true);
        if($code) $codes[$code] = $code; // make unique list
    }
    $codes = array_unique($codes);
    sort($codes);

    // Get all regions (taxonomy)
    $regions = get_terms(array(
        'taxonomy' => 'job_region',
        'hide_empty' => true,
    ));

    // Get query vars if preselected
    $selected_code = isset($_GET['code']) ? sanitize_text_field($_GET['code']) : '';
    $selected_region = isset($_GET['region']) ? sanitize_text_field($_GET['region']) : '';
    $selected_city = isset($_GET['city']) ? sanitize_text_field($_GET['city']) : '';

    // Agar region selected hai to uski cities load karo
    $region_cities_map = cjp_get_region_cities_map();
    $initial_cities = !empty($selected_region) && isset($region_cities_map[$selected_region]) 
        ? $region_cities_map[$selected_region] 
        : array();

    ob_start(); ?>

    <div class="cjp-advanced-job-filter">
        <select id="cjp-filter-code">
            <option value="">Select Code</option>
            <?php foreach($codes as $code): ?>
                <option value="<?php echo esc_attr($code); ?>" <?php selected($selected_code, $code); ?>><?php echo esc_html($code); ?></option>
            <?php endforeach; ?>
        </select>

        <select id="cjp-filter-region">
            <option value="">Select Region</option>
            <?php foreach($regions as $region): ?>
                <option value="<?php echo esc_attr($region->slug); ?>" <?php selected($selected_region, $region->slug); ?>><?php echo esc_html($region->name); ?></option>
            <?php endforeach; ?>
        </select>

        <select id="cjp-filter-city" <?php echo empty($initial_cities) ? 'disabled' : ''; ?>>
            <option value="">Select City</option>
            <?php foreach($initial_cities as $city): ?>
                <option value="<?php echo esc_attr($city); ?>" <?php selected($selected_city, $city); ?>><?php echo esc_html($city); ?></option>
            <?php endforeach; ?>
        </select>

        <button type="button" id="cjp-filter-apply">Apply Filter</button>
        <button type="button" id="cjp-filter-clear">Clear</button>
    </div>

    <script>
    jQuery(document).ready(function($){
        var baseURL = window.location.href.split('?')[0];
        var $regionSelect = $('#cjp-filter-region');
        var $citySelect = $('#cjp-filter-city');

        // Jab region change ho to cities load karo
        $regionSelect.on('change', function(){
            var region = $(this).val();
            
            // City dropdown ko reset karo
            $citySelect.html('<option value="">Select City</option>').prop('disabled', true);
            
            if(!region) {
                return;
            }

            // AJAX se cities load karo
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'cjp_get_cities',
                    region: region,
                    nonce: '<?php echo wp_create_nonce('cjp_filter_nonce'); ?>'
                },
                success: function(response){
                    if(response.success && response.data.cities.length > 0) {
                        $citySelect.html('<option value="">Select City</option>');
                        $.each(response.data.cities, function(index, city){
                            $citySelect.append('<option value="' + city + '">' + city + '</option>');
                        });
                        $citySelect.prop('disabled', false);
                    }
                },
                error: function(){
                    alert('Error loading cities');
                }
            });
        });

        // Apply Filter
        $('#cjp-filter-apply').on('click', function(){
            var code = $('#cjp-filter-code').val();
            var region = $regionSelect.val();
            var city = $citySelect.val();

            var params = [];
            if(code) params.push('code=' + encodeURIComponent(code));
            if(region) params.push('region=' + encodeURIComponent(region));
            if(city) params.push('city=' + encodeURIComponent(city));

            window.location.href = baseURL + (params.length ? '?' + params.join('&') : '');
        });

        // Clear Filter
        $('#cjp-filter-clear').on('click', function(){
            window.location.href = baseURL;
        });
    });
    </script>

    <?php
    return ob_get_clean();
}
add_shortcode('job_advanced_filter', 'cjp_advanced_job_filter_shortcode');