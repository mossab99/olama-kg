<?php

if (!defined('ABSPATH')) {
    exit;
}

class Olama_KG_Admin {
    private $repository;

    public function __construct(Olama_KG_Session_Repository $repository) {
        $this->repository = $repository;
        add_action('admin_menu', array($this, 'register_menu'), 30);
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('admin_init', array($this, 'redirect_legacy_page'), 1);
        add_action('admin_init', array($this, 'handle_save'));
        add_action('wp_ajax_olama_save_kg_session', array($this, 'ajax_save'));
    }

    public function register_menu() {
        add_menu_page(
            __('Olama KG', 'olama-kg'),
            __('Olama KG', 'olama-kg'),
            'olama_access_kg',
            'olama-kg',
            array($this, 'render_page'),
            'dashicons-smiley',
            29
        );
        add_submenu_page('olama-kg', __('KG Sessions', 'olama-kg'), __('KG Sessions', 'olama-kg'), 'olama_access_kg', 'olama-kg', array($this, 'render_page'));
    }

    public function redirect_legacy_page() {
        if (empty($_GET['page']) || 'olama-school-kg' !== sanitize_key(wp_unslash($_GET['page']))) {
            return;
        }
        $args = wp_unslash($_GET);
        $args['page'] = 'olama-kg';
        unset($args['_wpnonce']);
        wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
        exit;
    }

    public function enqueue_assets() {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        if ('olama-kg' !== $page) {
            return;
        }
        wp_enqueue_style('olama-kg-admin', OLAMA_KG_URL . 'assets/css/admin.css', array(), $this->asset_version('assets/css/admin.css'));
        wp_enqueue_script('olama-kg-admin', OLAMA_KG_URL . 'assets/js/admin.js', array(), $this->asset_version('assets/js/admin.js'), true);
    }

    public function render_page() {
        if (!Olama_School_Permissions::can('olama_access_kg')) {
            wp_die(esc_html__('You do not have permission to access Olama KG.', 'olama-kg'), '', array('response' => 403));
        }
        $active_year = Olama_School_Academic::get_active_year();
        $academic_years = Olama_School_Academic::get_years();
        $selected_year_id = isset($_GET['academic_year_id']) ? absint($_GET['academic_year_id']) : ($active_year ? absint($active_year->id) : 0);
        $selected_year = $selected_year_id ? Olama_School_Academic::get_year($selected_year_id) : null;
        if (!$selected_year && $active_year) {
            $selected_year = $active_year;
            $selected_year_id = absint($active_year->id);
        }
        $semesters = $selected_year ? Olama_School_Academic::get_semesters($selected_year_id) : array();
        $default_semester = $selected_year ? Olama_School_Academic::get_active_semester($selected_year_id) : null;
        if (!$default_semester && $semesters) {
            $default_semester = end($semesters);
        }
        $selected_semester_id = isset($_GET['semester_id']) ? absint($_GET['semester_id']) : ($default_semester ? absint($default_semester->id) : 0);
        $selected_semester = $this->semester_from_list($semesters, $selected_semester_id);
        if (!$selected_semester && $default_semester) {
            $selected_semester = $default_semester;
            $selected_semester_id = absint($default_semester->id);
        }
        $grades = Olama_School_Grade::get_grades();
        $selected_grade_id = isset($_GET['grade_id']) ? absint($_GET['grade_id']) : 0;
        $selected_section_id = isset($_GET['section_id']) ? absint($_GET['section_id']) : 0;
        $sections = $selected_grade_id && $selected_year ? Olama_School_Section::get_by_grade($selected_grade_id, $selected_year_id) : array();
        if (!$this->object_id_in_list($sections, $selected_section_id)) {
            $selected_section_id = 0;
        }
        $tabs = $this->allowed_tabs();
        if (!$tabs) {
            wp_die(esc_html__('You do not have access to a KG session type.', 'olama-kg'), '', array('response' => 403));
        }
        $active_tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : array_key_first($tabs);
        if (!isset($tabs[$active_tab])) {
            $active_tab = array_key_first($tabs);
        }
        $students = array();
        $session_data = array();
        if ($selected_year && $selected_semester && $selected_grade_id && $selected_section_id) {
            $students = Olama_School_Student::get_students(array('academic_year_id' => $selected_year_id, 'section_id' => $selected_section_id));
            $session_data = $this->repository->get_for_semester('photo_session' === $active_tab ? 'photo' : 'graduation', $selected_semester_id);
        }
        include OLAMA_KG_PATH . 'admin-views/sessions.php';
    }

    public function handle_save() {
        if (empty($_POST['olama_save_kg_session'])) {
            return;
        }
        check_admin_referer('olama_kg_session_save', 'olama_kg_nonce');
        $result = $this->save_request(wp_unslash($_POST));
        $tab = isset($_POST['session_type']) && 'graduation' === $_POST['session_type'] ? 'graduation_session' : 'photo_session';
        $url = add_query_arg(array(
            'page' => 'olama-kg',
            'tab' => $tab,
            'academic_year_id' => isset($_POST['academic_year_id']) ? absint($_POST['academic_year_id']) : 0,
            'semester_id' => isset($_POST['semester_id']) ? absint($_POST['semester_id']) : 0,
            'grade_id' => isset($_POST['grade_id']) ? absint($_POST['grade_id']) : 0,
            'section_id' => isset($_POST['section_id']) ? absint($_POST['section_id']) : 0,
            is_wp_error($result) ? 'kg_error' : 'kg_saved' => '1',
        ), admin_url('admin.php'));
        wp_safe_redirect($url);
        exit;
    }

    public function ajax_save() {
        check_ajax_referer('olama_kg_session_save', 'nonce');
        $request = wp_unslash($_POST);
        if (isset($request['data']) && !isset($request['kg_data'])) {
            $request['kg_data'] = array();
            foreach ((array) $request['data'] as $item) {
                if (!empty($item['student_uid'])) {
                    $request['kg_data'][sanitize_text_field($item['student_uid'])] = $item;
                }
            }
        }
        $result = $this->save_request($request);
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        wp_send_json_success(array('saved' => $result));
    }

    private function save_request(array $request) {
        $type = isset($request['session_type']) ? sanitize_key($request['session_type']) : '';
        if (!in_array($type, array('photo', 'graduation'), true)) {
            return new WP_Error('invalid_type', __('Invalid KG session type.', 'olama-kg'));
        }
        $capability = 'photo' === $type ? 'olama_manage_kg_photo_session' : 'olama_manage_kg_graduation_session';
        if (!Olama_School_Permissions::can('olama_access_kg') || !Olama_School_Permissions::can($capability)) {
            return new WP_Error('forbidden', __('You are not allowed to update this KG session.', 'olama-kg'));
        }
        $section_id = isset($request['section_id']) ? absint($request['section_id']) : 0;
        $grade_id = isset($request['grade_id']) ? absint($request['grade_id']) : 0;
        $academic_year_id = isset($request['academic_year_id']) ? absint($request['academic_year_id']) : 0;
        $semester_id = isset($request['semester_id']) ? absint($request['semester_id']) : 0;
        $academic_year = $academic_year_id ? Olama_School_Academic::get_year($academic_year_id) : null;
        $semester = $semester_id ? Olama_School_Academic::get_semester($semester_id) : null;
        $section = $section_id ? Olama_School_Section::get_section($section_id) : null;
        if (
            !$grade_id || !$academic_year || !$semester || !$section ||
            absint($semester->academic_year_id) !== $academic_year_id ||
            absint($section->academic_year_id) !== $academic_year_id ||
            absint($section->grade_id) !== $grade_id
        ) {
            return new WP_Error('invalid_context', __('The academic year, semester, grade, or section is invalid.', 'olama-kg'));
        }
        $students = Olama_School_Student::get_students(array('academic_year_id' => $academic_year_id, 'section_id' => $section_id));
        $allowed = array_fill_keys(wp_list_pluck($students, 'student_uid'), true);
        $data = isset($request['kg_data']) && is_array($request['kg_data']) ? $request['kg_data'] : array();
        $rows = array();
        foreach ($data as $uid => $row) {
            $uid = sanitize_text_field($uid);
            if (!isset($allowed[$uid]) || !is_array($row)) {
                continue;
            }
            $rows[$uid] = $row;
        }
        $saved = $this->repository->save_batch($type, $academic_year_id, $semester_id, $rows);
        if (false === $saved) {
            return new WP_Error('database_error', __('The KG session could not be saved; no rows were changed.', 'olama-kg'));
        }
        if (class_exists('Olama_Core_Logger')) {
            Olama_Core_Logger::log('kg_session_saved', sprintf('Saved %d %s KG session rows.', $saved, $type), 'kg');
        }
        return $saved;
    }

    private function semester_from_list(array $semesters, $semester_id) {
        foreach ($semesters as $semester) {
            if (absint($semester->id) === absint($semester_id)) {
                return $semester;
            }
        }
        return null;
    }

    private function object_id_in_list(array $objects, $id) {
        if (!$id) {
            return false;
        }
        foreach ($objects as $object) {
            if (isset($object->id) && absint($object->id) === absint($id)) {
                return true;
            }
        }
        return false;
    }

    private function allowed_tabs() {
        $tabs = array();
        if (Olama_School_Permissions::can('olama_manage_kg_photo_session')) {
            $tabs['photo_session'] = __('Photo Session', 'olama-kg');
        }
        if (Olama_School_Permissions::can('olama_manage_kg_graduation_session')) {
            $tabs['graduation_session'] = __('Graduation Session', 'olama-kg');
        }
        return $tabs;
    }

    private function asset_version($relative_path) {
        $path = OLAMA_KG_PATH . $relative_path;
        return OLAMA_KG_VERSION . '-' . (file_exists($path) ? filemtime($path) : '0');
    }
}
