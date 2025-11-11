<?php
if ( ! defined('ABSPATH') ) exit;

// Add Meta Box
function jlm_add_job_meta_box() {
    add_meta_box(
        'jlm_job_meta',
        'Job Details',
        'jlm_job_meta_callback',
        'job',
        'normal',
        'default'
    );
}
add_action('add_meta_boxes', 'jlm_add_job_meta_box');

// Meta Box HTML
function jlm_job_meta_callback($post) {

    $code     = get_post_meta($post->ID, '_job_code', true);
    $location = get_post_meta($post->ID, '_job_location', true);
    $schedule = get_post_meta($post->ID, '_job_schedule', true);

    ?>
    <style>
    .jlm-field { margin-bottom: 15px; }
    .jlm-field label { display:block; font-weight:bold; margin-bottom: 5px; }
    </style>

    <div class="jlm-field">
        <label>Code</label>
        <input type="text" name="job_code" value="<?php echo esc_attr($code); ?>" style="width:100%;">
    </div>

    <div class="jlm-field">
        <label>Location</label>
        <input type="text" name="job_location" value="<?php echo esc_attr($location); ?>" style="width:100%;">
    </div>

    <div class="jlm-field">
        <label>Schedule</label>
        <textarea name="job_schedule" rows="5" style="width:100%;"><?php echo esc_textarea($schedule); ?></textarea>
    </div>
    <?php
}

// Save Meta
function jlm_save_job_meta($post_id) {

    if (isset($_POST['job_code'])) {
        update_post_meta($post_id, '_job_code', sanitize_text_field($_POST['job_code']));
    }
    if (isset($_POST['job_location'])) {
        update_post_meta($post_id, '_job_location', sanitize_text_field($_POST['job_location']));
    }
    if (isset($_POST['job_schedule'])) {
        update_post_meta($post_id, '_job_schedule', sanitize_textarea_field($_POST['job_schedule']));
    }
}
add_action('save_post', 'jlm_save_job_meta');
