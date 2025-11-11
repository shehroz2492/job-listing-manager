<?php
/**
 * Plugin Name: Job Listing Manager
 * Description: Manage and display job listings with filters.
 * Version: 1.0
 * Author: Shehroz Aftab
 */

// Exit if accessed directly
if ( ! defined('ABSPATH') ) exit;

// Define plugin paths
define('JLM_PATH', plugin_dir_path(__FILE__));
define('JLM_URL', plugin_dir_url(__FILE__));


// Include core files
require_once JLM_PATH . 'includes/cpt-register.php';
require_once JLM_PATH . 'includes/meta-fields.php';
require_once JLM_PATH . 'includes/taxonomies.php';
require_once JLM_PATH . 'includes/shortcode-filters.php';
require_once JLM_PATH . 'includes/shortcode-list.php';
require_once JLM_PATH . 'includes/query-handler.php';

// Load CSS & JS
function jlm_enqueue_assets() {
    wp_enqueue_style('jlm-style', JLM_URL . 'assets/css/style.css');
    wp_enqueue_script('jlm-filters', JLM_URL . 'assets/js/filters.js', array('jquery'), false, true);
}
add_action('wp_enqueue_scripts', 'jlm_enqueue_assets');
