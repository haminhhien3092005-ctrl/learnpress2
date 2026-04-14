<?php
/**
 * Plugin Name: LearnPress Custom Addon
 * Description: Notification Bar, Course Info Shortcode with Dashicons and auto-hide.
 * Version: 1.0
 * Author: Hien
 */

if (!defined('ABSPATH')) {
    exit;
}

// Nạp thư viện Dashicons ra ngoài giao diện (Frontend)
function lp_custom_enqueue_dashicons() {
    wp_enqueue_style('dashicons');
}
add_action('wp_enqueue_scripts', 'lp_custom_enqueue_dashicons');

/* ==========================================================================
   YÊU CẦU 1: THANH THÔNG BÁO (NOTIFICATION BAR)
   ========================================================================== */

function lp_custom_notification_bar() {
    if ( ! is_singular( array( 'lp_course', 'lp_lesson', 'lp_quiz' ) ) && ! ( function_exists('learn_press_is_courses') && learn_press_is_courses() ) ) {
        return;
    }

    echo '<div id="lp-custom-notification-bar">';
    // Thêm icon cái loa (megaphone) cho thông báo
    echo '<span class="dashicons dashicons-megaphone" style="margin-right: 8px; vertical-align: middle;"></span>';
    
    if ( is_user_logged_in() ) {
        $current_user = wp_get_current_user();
        echo 'Chào ' . esc_html( $current_user->display_name ) . ', bạn đã sẵn sàng bắt đầu bài học hôm nay chưa?';
    } else {
        $login_url = wp_login_url( get_permalink() );
        echo 'Đăng nhập để lưu tiến độ học tập! <a href="' . esc_url( $login_url ) . '" style="color: #fff; text-decoration: underline; margin-left: 10px;">Đăng nhập ngay</a>';
    }
    echo '</div>';
}
add_action( 'wp_footer', 'lp_custom_notification_bar' );

// (Giữ nguyên hàm lp_custom_notification_css và lp_custom_notification_js từ bản trước)
function lp_custom_notification_css() {
    if ( ! is_singular( array( 'lp_course', 'lp_lesson', 'lp_quiz' ) ) && ! ( function_exists('learn_press_is_courses') && learn_press_is_courses() ) ) {
        return;
    }
    ?>
    <style>
        #lp-custom-notification-bar {
            position: fixed; top: 0; left: 0; width: 100%;
            background-color: #ff9800; color: #ffffff;
            text-align: center; padding: 12px 0; font-size: 15px; font-weight: bold;
            z-index: 99999; box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            transition: opacity 0.8s ease, transform 0.8s ease;
        }
        .admin-bar #lp-custom-notification-bar { top: 32px; }
        body { transition: margin-top 0.8s ease; margin-top: 45px !important; }
    </style>
    <?php
}
add_action( 'wp_head', 'lp_custom_notification_css' );

function lp_custom_notification_js() {
    ?>
    <script type="text/javascript">
        jQuery(document).ready(function($) {
            setTimeout(function() {
                $('#lp-custom-notification-bar').css({'opacity': '0', 'transform': 'translateY(-50px)'});
                setTimeout(function() {
                    $('#lp-custom-notification-bar').remove();
                    $('body').css('margin-top', '0');
                }, 800);
            }, 5000);
        });
    </script>
    <?php
}
add_action( 'wp_footer', 'lp_custom_notification_js' );

/* ==========================================================================
   YÊU CẦU 2: SHORTCODE THỐNG KÊ CHI TIẾT KHÓA HỌC
   ========================================================================== */

function lp_course_info_shortcode($atts) {
    $atts = shortcode_atts(array('id' => get_the_ID()), $atts);
    $course_id = absint($atts['id']);
    $course = learn_press_get_course($course_id);
    if (!$course) return 'Không tìm thấy khóa học.';

    $lessons = $course->get_items('lp_lesson');
    $lesson_count = count($lessons);
    $duration = $course->get_data('duration');

    $user_status = 'Chưa đăng ký';
    if (is_user_logged_in()) {
        $user = learn_press_get_user(get_current_user_id());
        $status = $user->get_course_status($course_id);
        if ($status === 'enrolled') $user_status = 'Đã đăng ký';
        elseif ($status === 'finished') $user_status = 'Đã hoàn thành';
        elseif ($status === 'in-progress') $user_status = 'Đang học';
    }

    ob_start();
    ?>
    <div class="lp-course-info-box" style="border: 2px solid #ff9800; padding: 20px; border-radius: 10px; background: #fffaf0; margin: 20px 0;">
        <h4 style="margin-top:0; color: #e65100;">
            <span class="dashicons dashicons-analytics" style="margin-right: 5px;"></span> Thông tin chi tiết
        </h4>
        <p>
            <span class="dashicons dashicons-welcome-learn-more" style="margin-right: 5px; color: #ff9800;"></span>
            <strong>Số lượng bài học:</strong> <?php echo $lesson_count; ?> bài
        </p>
        <p>
            <span class="dashicons dashicons-clock" style="margin-right: 5px; color: #ff9800;"></span>
            <strong>Thời gian dự kiến:</strong> <?php echo esc_html($duration); ?>
        </p>
        <p>
            <span class="dashicons dashicons-admin-users" style="margin-right: 5px; color: #ff9800;"></span>
            <strong>Trạng thái của bạn:</strong> 
            <span style="background: #ffcc80; padding: 2px 8px; border-radius: 4px;"><?php echo $user_status; ?></span>
        </p>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('lp_course_info', 'lp_course_info_shortcode');

/* ==========================================================================
   YÊU CẦU 3: TÙY BIẾN STYLE NÚT BẤM (GIỮ NGUYÊN)
   ========================================================================== */

function lp_custom_button_colors() {
    ?>
    <style>
        .lp-button.button-enroll-course, .enroll-button, .lp-course-buttons .button {
            background-color: #ff9800 !important; color: #fff !important; border: none !important;
            padding: 10px 25px !important; border-radius: 5px !important; font-weight: bold !important;
        }
        .lp-button.button-finish-course {
            background-color: #4caf50 !important; color: #fff !important; border: none !important;
            padding: 10px 25px !important; border-radius: 5px !important;
        }
        .lp-button:hover { opacity: 0.9; }
    </style>
    <?php
}
add_action('wp_head', 'lp_custom_button_colors');