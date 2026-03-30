<?php
/**
 * Plugin Name: LearnPress Stats Dashboard
 * Description: Hiển thị thống kê khóa học và học viên cho LearnPress.
 * Version: 1.0
 * Author: Nguyen Hung
 */

// Ngăn chặn truy cập trực tiếp
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Hàm hỗ trợ lấy dữ liệu từ Database
 */
function lp_stats_get_data() {
    global $wpdb;

    // 1. Tổng số khóa học (Sử dụng hàm mặc định của WordPress cho nhanh)
    $total_courses = wp_count_posts('lp_course')->publish;

    // 2. Tổng số học viên đã đăng ký (Đếm số User ID duy nhất trong bảng learnpress_user_items)
    // Table: wp_learnpress_user_items
    $total_students = $wpdb->get_var("
        SELECT COUNT(DISTINCT user_id) 
        FROM {$wpdb->prefix}learnpress_user_items 
        WHERE item_type = 'lp_course'
    ");

    // 3. Số lượng khóa học đã được hoàn thành (Status: completed)
    $completed_courses = $wpdb->get_var($wpdb->prepare("
        SELECT COUNT(*) 
        FROM {$wpdb->prefix}learnpress_user_items 
        WHERE item_type = 'lp_course' 
        AND status = %s", 'completed'
    ));

    return array(
        'courses'   => $total_courses,
        'students'  => $total_students ? $total_students : 0,
        'completed' => $completed_courses ? $completed_courses : 0,
    );
}

// Đăng ký Widget vào Dashboard
add_action('wp_dashboard_setup', 'lp_stats_register_dashboard_widget');

function lp_stats_register_dashboard_widget() {
    wp_add_dashboard_widget(
        'lp_stats_widget', 
        'Thống kê LearnPress', 
        'lp_stats_widget_display'
    );
}

// Nội dung hiển thị trong Widget
function lp_stats_widget_display() {
    $data = lp_stats_get_data();
    echo '<p><strong>Tổng số khóa học:</strong> ' . esc_html($data['courses']) . '</p>';
    echo '<p><strong>Tổng số học viên:</strong> ' . esc_html($data['students']) . '</p>';
    echo '<p><strong>Khóa học hoàn thành:</strong> ' . esc_html($data['completed']) . '</p>';
}

// Đăng ký Shortcode
add_shortcode('lp_total_stats', 'lp_stats_shortcode_callback');

function lp_stats_shortcode_callback() {
    $data = lp_stats_get_data();
    
    ob_start(); // Bắt đầu lưu bộ nhớ đệm để trả về chuỗi
    ?>
    <div class="lp-stats-summary" style="padding: 15px; border: 1px solid #eee; background: #f9f9f9;">
        <h4>Bảng Thống Kê Học Tập</h4>
        <ul>
            <li>Khóa học hiện có: <?php echo $data['courses']; ?></li>
            <li>Học viên đăng ký: <?php echo $data['students']; ?></li>
            <li>Số khóa học đã hoàn thành: <?php echo $data['completed']; ?></li>
        </ul>
    </div>
    <?php
    return ob_get_clean();
}