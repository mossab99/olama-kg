<?php

if (!defined('ABSPATH')) {
    exit;
}

class Olama_KG_DB {
    public static function install() {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset_collate = $wpdb->get_charset_collate();
        $photo = $wpdb->prefix . 'olama_kg_photo_session';
        $graduation = $wpdb->prefix . 'olama_kg_graduation_session';

        dbDelta("CREATE TABLE {$photo} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            academic_year_id BIGINT UNSIGNED NOT NULL,
            semester_id BIGINT UNSIGNED NOT NULL,
            student_uid VARCHAR(100) NOT NULL,
            attended_session TINYINT(1) NOT NULL DEFAULT 0,
            fees_collected VARCHAR(50) NULL,
            photo_received TINYINT(1) NOT NULL DEFAULT 0,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY student_semester (student_uid, semester_id),
            KEY academic_year_id (academic_year_id),
            KEY semester_id (semester_id)
        ) {$charset_collate};");

        dbDelta("CREATE TABLE {$graduation} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            academic_year_id BIGINT UNSIGNED NOT NULL,
            semester_id BIGINT UNSIGNED NOT NULL,
            student_uid VARCHAR(100) NOT NULL,
            participate TINYINT(1) NOT NULL DEFAULT 0,
            fees VARCHAR(50) NULL,
            custom_fees VARCHAR(50) NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY student_semester (student_uid, semester_id),
            KEY academic_year_id (academic_year_id),
            KEY semester_id (semester_id)
        ) {$charset_collate};");
    }

    public static function required_tables() {
        global $wpdb;
        return array(
            $wpdb->prefix . 'olama_kg_photo_session',
            $wpdb->prefix . 'olama_kg_graduation_session',
        );
    }

    /**
     * Remove session rows whose School academic records no longer exist.
     *
     * Olama School does not currently expose deletion hooks for its custom
     * academic tables, so cleanup is performed from the dependent plugin.
     */
    public static function cleanup_orphans() {
        global $wpdb;

        $academic_years = $wpdb->prefix . 'olama_academic_years';
        $semesters = $wpdb->prefix . 'olama_semesters';
        $deleted = 0;

        foreach (array($academic_years, $semesters) as $parent_table) {
            if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $parent_table)) !== $parent_table) {
                return 0;
            }
        }

        foreach (self::required_tables() as $table) {
            if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
                continue;
            }
            $result = $wpdb->query(
                "DELETE kg FROM `" . esc_sql($table) . "` kg
                 LEFT JOIN `" . esc_sql($academic_years) . "` ay ON ay.id = kg.academic_year_id
                 LEFT JOIN `" . esc_sql($semesters) . "` sem
                    ON sem.id = kg.semester_id AND sem.academic_year_id = kg.academic_year_id
                 WHERE ay.id IS NULL OR sem.id IS NULL"
            );
            if (false !== $result) {
                $deleted += (int) $result;
            }
        }

        return $deleted;
    }
}
