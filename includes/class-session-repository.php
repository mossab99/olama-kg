<?php

if (!defined('ABSPATH')) {
    exit;
}

class Olama_KG_Session_Repository {
    public function get_for_semester($session_type, $semester_id) {
        global $wpdb;
        $table = $this->table($session_type);
        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT * FROM `' . esc_sql($table) . '` WHERE semester_id = %d ORDER BY student_uid ASC',
            absint($semester_id)
        ));
        $indexed = array();
        foreach ($rows as $row) {
            $indexed[$row->student_uid] = $row;
        }
        return $indexed;
    }

    public function save($session_type, $academic_year_id, $semester_id, $student_uid, array $data) {
        global $wpdb;
        $table = $this->table($session_type);
        $student_uid = sanitize_text_field($student_uid);
        if ('' === $student_uid) {
            return false;
        }

        $row = array(
            'academic_year_id' => absint($academic_year_id),
            'semester_id' => absint($semester_id),
            'student_uid' => $student_uid,
        );
        if ('photo' === $session_type) {
            $row['attended_session'] = empty($data['attended_session']) ? 0 : 1;
            $row['fees_collected'] = sanitize_text_field(isset($data['fees_collected']) ? $data['fees_collected'] : '');
            $row['photo_received'] = empty($data['photo_received']) ? 0 : 1;
        } else {
            $row['participate'] = empty($data['participate']) ? 0 : 1;
            $row['fees'] = sanitize_text_field(isset($data['fees']) ? $data['fees'] : '');
            $row['custom_fees'] = sanitize_text_field(isset($data['custom_fees']) ? $data['custom_fees'] : '');
        }

        $existing = $wpdb->get_var($wpdb->prepare(
            'SELECT id FROM `' . esc_sql($table) . '` WHERE student_uid = %s AND semester_id = %d',
            $student_uid,
            absint($semester_id)
        ));
        if ($existing) {
            return false !== $wpdb->update($table, $row, array('id' => absint($existing)));
        }
        return false !== $wpdb->insert($table, $row);
    }

    /**
     * Save a complete request atomically so a failed row cannot leave a
     * partially updated session.
     */
    public function save_batch($session_type, $academic_year_id, $semester_id, array $rows) {
        global $wpdb;

        if (false === $wpdb->query('START TRANSACTION')) {
            return false;
        }

        foreach ($rows as $student_uid => $data) {
            if (!is_array($data) || !$this->save($session_type, $academic_year_id, $semester_id, $student_uid, $data)) {
                $wpdb->query('ROLLBACK');
                return false;
            }
        }

        if (false === $wpdb->query('COMMIT')) {
            $wpdb->query('ROLLBACK');
            return false;
        }

        return count($rows);
    }

    private function table($session_type) {
        global $wpdb;
        return 'photo' === $session_type
            ? $wpdb->prefix . 'olama_kg_photo_session'
            : $wpdb->prefix . 'olama_kg_graduation_session';
    }
}
