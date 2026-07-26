<?php
/**
 * Plugin Name: Olama KG
 * Plugin URI: https://olama.online
 * Description: Photo and graduation session management for Olama kindergarten students.
 * Version: 1.1.0
 * Author: Olama
 * Text Domain: olama-kg
 * Domain Path: /languages
 * Requires Plugins: olama-school
 */

if (!defined('ABSPATH')) {
    exit;
}

define('OLAMA_KG_VERSION', '1.1.0');
define('OLAMA_KG_FILE', __FILE__);
define('OLAMA_KG_PATH', plugin_dir_path(__FILE__));
define('OLAMA_KG_URL', plugin_dir_url(__FILE__));

require_once OLAMA_KG_PATH . 'includes/class-db.php';
require_once OLAMA_KG_PATH . 'includes/class-plugin.php';

register_activation_hook(__FILE__, array('Olama_KG_Plugin', 'activate'));
add_action('plugins_loaded', array('Olama_KG_Plugin', 'instance'), 20);
