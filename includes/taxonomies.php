<?php
if ( ! defined('ABSPATH') ) exit;

// Register Job Region Taxonomy
function jlm_register_job_region_tax() {

    $labels = array(
        'name'              => 'Regions',
        'singular_name'     => 'Region',
        'search_items'      => 'Search Regions',
        'all_items'         => 'All Regions',
        'edit_item'         => 'Edit Region',
        'update_item'       => 'Update Region',
        'add_new_item'      => 'Add New Region',
        'menu_name'         => 'Job Regions'
    );

    $args = array(
        'hierarchical'      => true,       // like categories
        'labels'            => $labels,
        'public'            => true,
        'show_admin_column' => true,
        'show_in_rest'      => true,
        'rewrite'           => array('slug' => 'job-region')
    );

    register_taxonomy('job_region', array('job'), $args);
}
add_action('init', 'jlm_register_job_region_tax');
