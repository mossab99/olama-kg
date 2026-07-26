<?php

if (!defined('ABSPATH')) {
    exit;
}

$is_photo = 'photo_session' === $active_tab;
$session_type = $is_photo ? 'photo' : 'graduation';
$semester_id = $selected_semester ? absint($selected_semester->id) : 0;
?>
<div class="wrap olama-kg-admin">
    <div class="kg-page">
        <header class="kg-header">
            <div>
                <h1><?php esc_html_e('KG الروضة', 'olama-kg'); ?></h1>
                <p><?php esc_html_e('Manage and track kindergarten photo and graduation sessions.', 'olama-kg'); ?></p>
            </div>
            <div class="kg-header-meta">
                <span><strong><?php esc_html_e('Academic Year:', 'olama-kg'); ?></strong> <?php echo esc_html($selected_year ? $selected_year->year_name : '—'); ?></span>
                <span><strong><?php esc_html_e('Semester:', 'olama-kg'); ?></strong> <?php echo esc_html($selected_semester ? $selected_semester->semester_name : '—'); ?></span>
            </div>
        </header>

        <?php if (isset($_GET['kg_saved'])): ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e('KG session changes were saved successfully.', 'olama-kg'); ?></p></div>
        <?php elseif (isset($_GET['kg_error'])): ?>
            <div class="notice notice-error is-dismissible"><p><?php esc_html_e('The KG session changes could not be saved.', 'olama-kg'); ?></p></div>
        <?php endif; ?>

        <?php if (!$selected_year || !$selected_semester): ?>
            <div class="kg-alert kg-alert-warning">
                <strong><?php esc_html_e('Academic selection required', 'olama-kg'); ?></strong>
                <p><?php esc_html_e('Create an academic year and semester in Olama School, then select them here.', 'olama-kg'); ?></p>
            </div>
        <?php endif; ?>

        <form method="get" class="kg-filter-grid">
            <input type="hidden" name="page" value="olama-kg">
            <input type="hidden" name="tab" value="<?php echo esc_attr($active_tab); ?>">
            <div class="kg-card">
                <label for="kg-academic-year"><?php esc_html_e('Academic Year', 'olama-kg'); ?></label>
                <select id="kg-academic-year" name="academic_year_id" data-auto-submit>
                    <option value=""><?php esc_html_e('— Select Academic Year —', 'olama-kg'); ?></option>
                    <?php foreach ($academic_years as $academic_year): ?>
                        <option value="<?php echo esc_attr($academic_year->id); ?>" <?php selected($selected_year_id, $academic_year->id); ?>><?php echo esc_html($academic_year->year_name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="kg-card">
                <label for="kg-semester"><?php esc_html_e('Semester', 'olama-kg'); ?></label>
                <select id="kg-semester" name="semester_id" data-auto-submit>
                    <option value=""><?php esc_html_e('— Select Semester —', 'olama-kg'); ?></option>
                    <?php foreach ($semesters as $semester): ?>
                        <option value="<?php echo esc_attr($semester->id); ?>" <?php selected($selected_semester_id, $semester->id); ?>><?php echo esc_html($semester->semester_name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="kg-card">
                <label for="kg-grade"><?php esc_html_e('Grade', 'olama-kg'); ?></label>
                <select id="kg-grade" name="grade_id" data-auto-submit>
                    <option value=""><?php esc_html_e('— Select Grade —', 'olama-kg'); ?></option>
                    <?php foreach ($grades as $grade): ?>
                        <option value="<?php echo esc_attr($grade->id); ?>" <?php selected($selected_grade_id, $grade->id); ?>><?php echo esc_html($grade->grade_name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="kg-card">
                <label for="kg-section"><?php esc_html_e('Section', 'olama-kg'); ?></label>
                <select id="kg-section" name="section_id" data-auto-submit>
                    <option value=""><?php esc_html_e('— Select Section —', 'olama-kg'); ?></option>
                    <?php foreach ($sections as $section): ?>
                        <option value="<?php echo esc_attr($section->id); ?>" <?php selected($selected_section_id, $section->id); ?>><?php echo esc_html($section->section_name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="kg-card kg-search-card">
                <button class="kg-button kg-button-primary" type="submit"><?php esc_html_e('Search', 'olama-kg'); ?></button>
            </div>
        </form>

        <nav class="kg-tabs" aria-label="<?php esc_attr_e('KG session types', 'olama-kg'); ?>">
            <?php foreach ($tabs as $tab_id => $tab_label):
                $url = add_query_arg(array(
                    'page' => 'olama-kg',
                    'tab' => $tab_id,
                    'academic_year_id' => $selected_year_id,
                    'semester_id' => $selected_semester_id,
                    'grade_id' => $selected_grade_id,
                    'section_id' => $selected_section_id,
                ), admin_url('admin.php'));
            ?>
                <a class="kg-tab<?php echo $active_tab === $tab_id ? ' is-active' : ''; ?>" href="<?php echo esc_url($url); ?>"><?php echo esc_html($tab_label); ?></a>
            <?php endforeach; ?>
        </nav>

        <section class="kg-content">
            <?php if (!$selected_year || !$selected_semester): ?>
                <div class="kg-empty"><span class="dashicons dashicons-calendar-alt"></span><h2><?php esc_html_e('Academic selection required', 'olama-kg'); ?></h2><p><?php esc_html_e('Select an academic year and semester to manage students.', 'olama-kg'); ?></p></div>
            <?php elseif (!$selected_grade_id || !$selected_section_id): ?>
                <div class="kg-empty"><span class="dashicons dashicons-search"></span><h2><?php esc_html_e('Selection required', 'olama-kg'); ?></h2><p><?php esc_html_e('Select a grade and section to manage students.', 'olama-kg'); ?></p></div>
            <?php elseif (!$students): ?>
                <div class="kg-empty"><span class="dashicons dashicons-groups"></span><h2><?php esc_html_e('No students found', 'olama-kg'); ?></h2><p><?php esc_html_e('There are no students enrolled in the selected section.', 'olama-kg'); ?></p></div>
            <?php else: ?>
                <form method="post" id="olama-kg-session-form" data-session-type="<?php echo esc_attr($session_type); ?>">
                    <input type="hidden" name="session_type" value="<?php echo esc_attr($session_type); ?>">
                    <input type="hidden" name="academic_year_id" value="<?php echo esc_attr($selected_year_id); ?>">
                    <input type="hidden" name="semester_id" value="<?php echo esc_attr($semester_id); ?>">
                    <input type="hidden" name="grade_id" value="<?php echo esc_attr($selected_grade_id); ?>">
                    <input type="hidden" name="section_id" value="<?php echo esc_attr($selected_section_id); ?>">
                    <?php wp_nonce_field('olama_kg_session_save', 'olama_kg_nonce'); ?>

                    <div class="kg-bulk-controls">
                        <?php if ($is_photo): ?>
                            <div class="kg-control-group">
                                <label for="kg-default-fees"><?php esc_html_e('Default fees', 'olama-kg'); ?></label>
                                <input id="kg-default-fees" type="text" inputmode="decimal" placeholder="0.00">
                                <button class="kg-button kg-button-secondary" type="button" data-apply="fees_collected"><?php esc_html_e('Apply to empty rows', 'olama-kg'); ?></button>
                            </div>
                            <div class="kg-control-group">
                                <button class="kg-button kg-button-secondary" type="button" data-toggle="attended_session"><?php esc_html_e('Toggle all attended', 'olama-kg'); ?></button>
                                <button class="kg-button kg-button-secondary" type="button" data-toggle="photo_received"><?php esc_html_e('Toggle all received', 'olama-kg'); ?></button>
                            </div>
                        <?php else: ?>
                            <div class="kg-control-group">
                                <label for="kg-default-fees"><?php esc_html_e('Default fees', 'olama-kg'); ?></label>
                                <input id="kg-default-fees" type="text" inputmode="decimal" placeholder="0.00">
                                <button class="kg-button kg-button-secondary" type="button" data-apply="fees"><?php esc_html_e('Apply', 'olama-kg'); ?></button>
                            </div>
                            <div class="kg-control-group">
                                <label for="kg-default-custom-fees"><?php esc_html_e('Default custom fees', 'olama-kg'); ?></label>
                                <input id="kg-default-custom-fees" type="text" inputmode="decimal" placeholder="0.00">
                                <button class="kg-button kg-button-secondary" type="button" data-apply="custom_fees"><?php esc_html_e('Apply', 'olama-kg'); ?></button>
                                <button class="kg-button kg-button-secondary" type="button" data-toggle="participate"><?php esc_html_e('Toggle all participating', 'olama-kg'); ?></button>
                            </div>
                        <?php endif; ?>
                        <button class="kg-button kg-button-primary" type="submit" name="olama_save_kg_session" value="1"><?php esc_html_e('Save all changes', 'olama-kg'); ?></button>
                    </div>

                    <div class="kg-table-wrap">
                        <table class="kg-table">
                            <thead><tr>
                                <th><?php esc_html_e('ID', 'olama-kg'); ?></th>
                                <th><?php esc_html_e('Student Name', 'olama-kg'); ?></th>
                                <?php if ($is_photo): ?>
                                    <th><?php esc_html_e('Attended Session', 'olama-kg'); ?></th><th><?php esc_html_e('Photo Fees Collected', 'olama-kg'); ?></th><th><?php esc_html_e('Received Photo', 'olama-kg'); ?></th>
                                <?php else: ?>
                                    <th><?php esc_html_e('Participating', 'olama-kg'); ?></th><th><?php esc_html_e('Fees', 'olama-kg'); ?></th><th><?php esc_html_e('Custom Fees', 'olama-kg'); ?></th>
                                <?php endif; ?>
                                <th><?php esc_html_e('Last Updated', 'olama-kg'); ?></th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ($students as $student):
                                $uid = $student->student_uid;
                                $row = isset($session_data[$uid]) ? $session_data[$uid] : null;
                            ?>
                                <tr>
                                    <td><?php echo esc_html($student->id); ?></td>
                                    <td><strong><?php echo esc_html($student->student_name); ?></strong></td>
                                    <?php if ($is_photo): ?>
                                        <td><input type="hidden" name="kg_data[<?php echo esc_attr($uid); ?>][attended_session]" value="0"><input type="checkbox" data-field="attended_session" name="kg_data[<?php echo esc_attr($uid); ?>][attended_session]" value="1" <?php checked($row ? $row->attended_session : 0, 1); ?>></td>
                                        <td><input type="text" inputmode="decimal" data-field="fees_collected" name="kg_data[<?php echo esc_attr($uid); ?>][fees_collected]" value="<?php echo esc_attr($row ? $row->fees_collected : ''); ?>" placeholder="0.00"></td>
                                        <td><input type="hidden" name="kg_data[<?php echo esc_attr($uid); ?>][photo_received]" value="0"><input type="checkbox" data-field="photo_received" name="kg_data[<?php echo esc_attr($uid); ?>][photo_received]" value="1" <?php checked($row ? $row->photo_received : 0, 1); ?>></td>
                                    <?php else: ?>
                                        <td><input type="hidden" name="kg_data[<?php echo esc_attr($uid); ?>][participate]" value="0"><input type="checkbox" data-field="participate" name="kg_data[<?php echo esc_attr($uid); ?>][participate]" value="1" <?php checked($row ? $row->participate : 0, 1); ?>></td>
                                        <td><input type="text" inputmode="decimal" data-field="fees" name="kg_data[<?php echo esc_attr($uid); ?>][fees]" value="<?php echo esc_attr($row ? $row->fees : ''); ?>" placeholder="0.00"></td>
                                        <td><input type="text" inputmode="decimal" data-field="custom_fees" name="kg_data[<?php echo esc_attr($uid); ?>][custom_fees]" value="<?php echo esc_attr($row ? $row->custom_fees : ''); ?>" placeholder="0.00"></td>
                                    <?php endif; ?>
                                    <td class="kg-updated"><?php echo esc_html($row ? $row->updated_at : '—'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="kg-footer-actions"><button class="kg-button kg-button-primary" type="submit" name="olama_save_kg_session" value="1"><?php esc_html_e('Save all changes', 'olama-kg'); ?></button></div>
                </form>
            <?php endif; ?>
        </section>
    </div>
</div>
