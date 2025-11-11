<?php
if ( ! defined('ABSPATH') ) exit;

// Register Custom Post Type Job
function jlm_register_job_cpt() {

    $labels = array(
        'name'               => 'Jobs',
        'singular_name'      => 'Job',
        'menu_name'          => 'Job Listings',
        'add_new'            => 'Add New Job',
        'add_new_item'       => 'Add New Job',
        'edit_item'          => 'Edit Job',
        'new_item'           => 'New Job',
        'view_item'          => 'View Job',
        'search_items'       => 'Search Jobs',
        'not_found'          => 'No Jobs found',
        'not_found_in_trash' => 'No Jobs found in Trash'
    );

    $args = array(
        'label'               => 'Jobs',
        'labels'              => $labels,
        'public'              => true,
        'menu_icon'           => 'dashicons-portfolio',
        'supports'            => array('title'),
        'has_archive'         => true,
        'rewrite'             => array('slug' => 'jobs'),
        'show_in_rest'        => true
    );

    register_post_type('job', $args);
}
add_action('init', 'jlm_register_job_cpt');
