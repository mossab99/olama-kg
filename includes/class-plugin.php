<?php

if (!defined('ABSPATH')) {
    exit;
}

final class Olama_KG_Plugin {
    private static $instance = null;
    private $available = false;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function activate() {
        if (!class_exists('Olama_School_Permissions') || !class_exists('Olama_School_Academic')) {
            deactivate_plugins(plugin_basename(OLAMA_KG_FILE));
            wp_die(
                esc_html__('Olama KG requires the Olama School plugin to be installed and active.', 'olama-kg'),
                esc_html__('Plugin dependency missing', 'olama-kg'),
                array('back_link' => true)
            );
        }
        Olama_KG_DB::install();
        update_option('olama_kg_db_version', OLAMA_KG_VERSION);
    }

    private function __construct() {
        load_plugin_textdomain('olama-kg', false, dirname(plugin_basename(OLAMA_KG_FILE)) . '/languages');
        add_action('admin_notices', array($this, 'dependency_notice'));
        add_filter('olama_core_capability_groups', array($this, 'register_capability_group'));
        add_action('olama_users_register_modules', array($this, 'register_users_module'), 30);
        add_filter('olama_dashboard_cards', array($this, 'register_hub_card'), 20);

        $this->available = $this->dependencies_available();
        if (!$this->available) {
            return;
        }

        require_once OLAMA_KG_PATH . 'includes/class-session-repository.php';
        require_once OLAMA_KG_PATH . 'includes/class-admin.php';
        if (is_admin()) {
            new Olama_KG_Admin(new Olama_KG_Session_Repository());
            add_action('admin_init', array($this, 'maybe_update_schema'), 5);
            add_action('admin_init', array($this, 'cleanup_orphaned_sessions'), 6);
        }
    }

    private function dependencies_available() {
        return defined('OLAMA_SCHOOL_FILE')
            && class_exists('Olama_School_Permissions')
            && class_exists('Olama_School_Academic')
            && class_exists('Olama_School_Grade')
            && class_exists('Olama_School_Section')
            && class_exists('Olama_School_Student');
    }

    public function maybe_update_schema() {
        if (get_option('olama_kg_db_version') === OLAMA_KG_VERSION) {
            return;
        }
        Olama_KG_DB::install();
        update_option('olama_kg_db_version', OLAMA_KG_VERSION);
    }

    public function register_capability_group($groups) {
        $groups['kg'] = array(
            'label' => __('KG Kindergarten', 'olama-kg'),
            'caps' => array(
                'olama_access_kg' => __('Access KG module', 'olama-kg'),
                'olama_manage_kg_photo_session' => __('Manage photo sessions', 'olama-kg'),
                'olama_manage_kg_graduation_session' => __('Manage graduation sessions', 'olama-kg'),
            ),
        );
        return $groups;
    }

    /**
     * Register tab-level permissions explicitly with Olama Users.
     *
     * These actions are not WordPress submenu pages, so automatic menu
     * discovery cannot expose them in the capabilities matrix.
     */
    public function register_users_module() {
        if (!function_exists('olama_users_register_module')) {
            return;
        }

        olama_users_register_module(array(
            'id' => 'olama_kg',
            'plugin' => 'olama-kg',
            'label' => __('Olama KG', 'olama-kg'),
            'capability' => 'olama_access_kg',
            'items' => array(
                array(
                    'id' => 'olama_kg.photo_session',
                    'type' => 'tab',
                    'label' => __('Photo Session', 'olama-kg'),
                    'capability' => 'olama_manage_kg_photo_session',
                ),
                array(
                    'id' => 'olama_kg.graduation_session',
                    'type' => 'tab',
                    'label' => __('Graduation Session', 'olama-kg'),
                    'capability' => 'olama_manage_kg_graduation_session',
                ),
            ),
        ));
    }

    public function cleanup_orphaned_sessions() {
        Olama_KG_DB::cleanup_orphans();
    }

    public function dependency_notice() {
        if ($this->available || !current_user_can('activate_plugins')) {
            return;
        }
        echo '<div class="notice notice-error"><p>'
            . esc_html__('Olama KG is inactive because Olama School is not active.', 'olama-kg')
            . '</p></div>';
    }

    public function register_hub_card($cards) {
        if (!$this->available) {
            return $cards;
        }
        foreach ($cards as &$card) {
            if (($card['id'] ?? '') === 'olama-school' && !empty($card['submenus'])) {
                $card['submenus'] = array_values(array_filter($card['submenus'], function ($submenu) {
                    return ($submenu['id'] ?? '') !== 'school.kg';
                }));
            }
        }
        unset($card);
        $cards[] = array(
            'id' => 'olama-kg',
            'label' => __('Olama KG', 'olama-kg'),
            'description' => __('Kindergarten photo and graduation session tracking.', 'olama-kg'),
            'icon' => 'dashicons-smiley',
            'accent' => '#7c3aed',
            'accent_rgb' => '124,58,237',
            'active' => true,
            'capability' => 'olama_access_kg',
            'primary_url' => admin_url('admin.php?page=olama-kg'),
            'submenus' => array(
                array('id' => 'kg.photo', 'label' => __('Photo Session', 'olama-kg'), 'icon' => 'dashicons-camera', 'url' => admin_url('admin.php?page=olama-kg&tab=photo_session'), 'capability' => 'olama_manage_kg_photo_session', 'color' => '#7c3aed'),
                array('id' => 'kg.graduation', 'label' => __('Graduation Session', 'olama-kg'), 'icon' => 'dashicons-awards', 'url' => admin_url('admin.php?page=olama-kg&tab=graduation_session'), 'capability' => 'olama_manage_kg_graduation_session', 'color' => '#7c3aed'),
            ),
        );
        return $cards;
    }
}
