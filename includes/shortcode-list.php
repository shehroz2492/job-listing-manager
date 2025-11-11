<?php
if ( ! defined('ABSPATH') ) exit;

// Enqueue CSS for the job listing shortcode
function cjp_enqueue_shortcode_styles() {
    global $post;
    if ( isset($post->post_content) && has_shortcode($post->post_content, 'job_listing') ) {
        $css_url  = JLM_URL . 'assets/style.css';
        $css_file = JLM_PATH . 'assets/style.css';
        wp_enqueue_style(
            'cjp-job-styles',
            $css_url,
            array(),
            file_exists($css_file) ? filemtime($css_file) : false
        );
    }
}
add_action('wp_enqueue_scripts', 'cjp_enqueue_shortcode_styles');


// Shortcode to display job regions as collapsible tabs
function cjp_job_listing_shortcode($atts) {

    // Get search parameters
    $search_location = isset($_GET['location']) ? sanitize_text_field($_GET['location']) : '';
    $search_code     = isset($_GET['code']) ? sanitize_text_field($_GET['code']) : '';

    // Get all job regions
    $regions = get_terms(array(
        'taxonomy' => 'job_region',
        'hide_empty' => true,
    ));

    if (empty($regions) || is_wp_error($regions)) return '<p>No job regions found.</p>';

    // Reorder regions: matched first
    if ($search_location || $search_code) {
        usort($regions, function($a, $b) use ($search_location, $search_code) {
            $a_jobs = new WP_Query(array(
                'post_type'=>'job',
                'tax_query'=>array(array('taxonomy'=>'job_region','field'=>'term_id','terms'=>$a->term_id)),
                'meta_query'=>array(
                    'relation'=>'AND',
                    array('key'=>'_job_location','value'=>$search_location,'compare'=>'LIKE'),
                    array('key'=>'_job_code','value'=>$search_code,'compare'=>'LIKE')
                )
            ));
            $b_jobs = new WP_Query(array(
                'post_type'=>'job',
                'tax_query'=>array(array('taxonomy'=>'job_region','field'=>'term_id','terms'=>$b->term_id)),
                'meta_query'=>array(
                    'relation'=>'AND',
                    array('key'=>'_job_location','value'=>$search_location,'compare'=>'LIKE'),
                    array('key'=>'_job_code','value'=>$search_code,'compare'=>'LIKE')
                )
            ));
            return $b_jobs->found_posts <=> $a_jobs->found_posts; 
        });
    }

    ob_start();
    ?>

    <div class="cjp-job-listing">

        <?php foreach ($regions as $region):

            $highlight_class = '';
            if($search_location || $search_code) {
                $matching_jobs = new WP_Query(array(
                    'post_type'=>'job',
                    'posts_per_page'=>1,
                    'tax_query'=>array(array('taxonomy'=>'job_region','field'=>'term_id','terms'=>$region->term_id)),
                    'meta_query'=>array(
                        'relation'=>'AND',
                        array('key'=>'_job_location','value'=>$search_location,'compare'=>'LIKE'),
                        array('key'=>'_job_code','value'=>$search_code,'compare'=>'LIKE')
                    )
                ));
                if($matching_jobs->have_posts()) $highlight_class = 'cjp-region-highlight';
                wp_reset_postdata();
            }

        ?>
            <div class="cjp-region-wrapper <?php echo esc_attr($highlight_class); ?>">
                <div class="cjp-region-header" data-region="cjp-region-<?php echo $region->term_id; ?>">
                    <img class="cjp-toggle-icon" src="<?php echo esc_url(JLM_URL . 'assets/Vector.svg'); ?>" alt="Toggle Arrow"> 
                    <h3><?php echo esc_html($region->name); ?></h3>
                </div>
                <div id="cjp-region-<?php echo $region->term_id; ?>" class="cjp-region-content">
                    <?php cjp_display_jobs($region->term_id, $search_location, $search_code); ?>
                </div>
            </div>
        <?php endforeach; ?>

    </div>

    <script>
    jQuery(document).ready(function($){
        $('.cjp-region-header').click(function(){
            var content = $(this).next('.cjp-region-content');
            content.slideToggle(200);
            $(this).find('.cjp-toggle-icon').toggleClass('open');
        });

        $('.cjp-region-highlight .cjp-region-content').slideDown();
        $('.cjp-region-highlight .cjp-toggle-icon').addClass('open');
    });
    </script>

    <?php
    return ob_get_clean();
}
add_shortcode('job_listing', 'cjp_job_listing_shortcode');


// Function to display jobs (with Apply Now button)
function cjp_display_jobs($region_id = '', $search_location = '', $search_code = '') {

    $apply_link = "https://milestonesmoments.com/careers-v2/#career-fom"; // <--- STATIC APPLY LINK HERE

    $args = array(
        'post_type'      => 'job',
        'posts_per_page' => -1,
        'orderby'        => 'meta_value',
        'order'          => 'ASC',
    );

    if ($region_id) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'job_region',
                'field'    => 'term_id',
                'terms'    => $region_id,
            ),
        );
    }

    $meta_query = array();
    if($search_location) {
        $meta_query[] = array('key'=>'_job_location','value'=>$search_location,'compare'=>'LIKE');
    }
    if($search_code) {
        $meta_query[] = array('key'=>'_job_code','value'=>$search_code,'compare'=>'LIKE');
    }
    if(!empty($meta_query)) $args['meta_query'] = $meta_query;

    $jobs = new WP_Query($args);

    if ($jobs->have_posts()):
        echo '<table class="cjp-job-table">';
        echo '<thead><tr><th>Code</th><th>Location</th><th>Schedule</th></tr></thead><tbody>';
        while ($jobs->have_posts()): $jobs->the_post();

            $code     = get_post_meta(get_the_ID(), '_job_code', true);
            $location = get_post_meta(get_the_ID(), '_job_location', true);
            $schedule = get_post_meta(get_the_ID(), '_job_schedule', true);
            $schedule_formatted = nl2br(str_replace("\n\n","\n<br><br>\n",esc_html($schedule)));

            echo '<tr>';
            echo '<td>'.esc_html($code).'</td>';
            echo '<td>'.esc_html($location).'</td>';
            echo '<td>';
            echo $schedule_formatted;

            // Button
            echo '<div style="margin-top:8px;">';
            echo '<a href="https://milestonesmoments.com/apply-for-careers/" class="cjp-apply-btn">Apply Now</a>';
            echo '</div>';

            echo '</td>';
            echo '</tr>';

        endwhile;
        echo '</tbody></table>';
        wp_reset_postdata();
    else:
        echo '<p>No jobs found in this region.</p>';
    endif;
}
