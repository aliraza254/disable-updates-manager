<?php
/**
 * Plugin Name: Plugin Updates Manager
 * Description: Manage and disable updates for specific plugins or WordPress core.
 * Version: 1.2
 * Author: Muhammad Ali Raza
 * Author URI: https://www.linkedin.com/in/muhammad-ali-raza-449587230/
 * Developer: Muhammad Ali Raza
 * Developer URI: https://github.com/aliraza254
 * Text Domain: dpum
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'DPUM_PATH', plugin_dir_path( __FILE__ ) );
define( 'DPUM_URL', plugin_dir_url( __FILE__ ) );
define( 'DPUM_VERSION', '1.2' );

// Autoload main class
require_once DPUM_PATH . 'includes/class-dpum-manager.php';

// Initialize plugin
new DPUM_Manager();
