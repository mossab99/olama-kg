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
            student_uid VARCHAR(50) NOT NULL,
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
            student_uid VARCHAR(50) NOT NULL,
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
}
