<?php
/*
Plugin Name: Books Plugin
Description: Manage and display books with meta fields, API recommendations, and card flip UI.
Version: 2.0
Author: Emmett Rushin
*/

// Load text domain for i18n
load_plugin_textdomain('books-plugin', false, dirname(plugin_basename(__FILE__)) . '/languages');

// Register Custom Post Type
add_action('init', function () {
    register_post_type('book', [
        'labels' => [
            'name' => __('Books', 'books-plugin'),
            'singular_name' => __('Book', 'books-plugin'),
        ],
        'public' => true,
        'has_archive' => true,
        'supports' => ['title', 'editor'],
        'menu_position' => 5,
        'show_in_rest' => true,
    ]);
});

// Meta Box
add_action('add_meta_boxes', function () {
    add_meta_box('book_details', __('Book Details', 'books-plugin'), function ($post) {
        wp_nonce_field('save_book_details', 'book_details_nonce');
        $genres = get_post_meta($post->ID, '_book_genres', true) ?: [];
        $author = get_post_meta($post->ID, '_book_author', true);
        $year = get_post_meta($post->ID, '_book_year', true);
        $summary = get_post_meta($post->ID, '_book_summary', true);
        $all_genres = ['Fantasy', 'Sci-Fi', 'Romance', 'Mystery', 'Thriller', 'Historical', 'Non-Fiction', 'YA', 'Horror', 'Bio'];

        echo '<p><label>' . __('Genres', 'books-plugin') . '</label><br><select name="book_genres[]" multiple style="width:100%;height:100px;">';
        foreach ($all_genres as $g) echo '<option value="' . esc_attr($g) . '" ' . (in_array($g, $genres) ? 'selected' : '') . '>' . esc_html($g) . '</option>';
        echo '</select></p>';
        echo '<p><label>' . __('Author', 'books-plugin') . '</label><br><input type="text" name="book_author" value="' . esc_attr($author) . '" style="width:100%"/></p>';
        echo '<p><label>' . __('Year Published', 'books-plugin') . '</label><br><input type="number" name="book_year" value="' . esc_attr($year) . '" style="width:100%"/></p>';
        echo '<p><label>' . __('Summary', 'books-plugin') . '</label><br><textarea name="book_summary" rows="4" style="width:100%">' . esc_textarea($summary) . '</textarea></p>';
    }, 'book');
});

add_action('save_post', function ($post_id) {
    if (!isset($_POST['book_details_nonce']) || !wp_verify_nonce($_POST['book_details_nonce'], 'save_book_details')) return;
    update_post_meta($post_id, '_book_genres', array_map('sanitize_text_field', $_POST['book_genres'] ?? []));
    update_post_meta($post_id, '_book_author', sanitize_text_field($_POST['book_author'] ?? ''));
    update_post_meta($post_id, '_book_year', intval($_POST['book_year'] ?? 0));
    update_post_meta($post_id, '_book_summary', sanitize_textarea_field($_POST['book_summary'] ?? ''));
});

// Recommendation API with caching
function books_fetch_recommendation($title) {
    $cache_key = 'book_recommend_' . md5($title);
    if ($cached = get_transient($cache_key)) return $cached;

    $url = 'https://05fe-174-99-103-62.ngrok-free.app/api/recommendation?title=' . urlencode($title);
    $res = wp_remote_get($url);
    if (is_wp_error($res)) return __('API error', 'books-plugin');
    $body = wp_remote_retrieve_body($res);
    $data = json_decode($body, true);
    if (json_last_error() !== JSON_ERROR_NONE || !isset($data['recommendation'])) return __('Invalid response', 'books-plugin');

    set_transient($cache_key, $data['recommendation'], HOUR_IN_SECONDS);
    return $data['recommendation'];
}

// Shortcode Display
add_shortcode('display_books', function () {
    $query = new WP_Query(['post_type' => 'book']);
    ob_start();
    if ($query->have_posts()) {
        echo '<div class="books-grid">';
        while ($query->have_posts()) {
            $query->the_post();
            $id = get_the_ID();
            $title = get_the_title();
            $author = get_post_meta($id, '_book_author', true);
            $year = get_post_meta($id, '_book_year', true);
            $genres = get_post_meta($id, '_book_genres', true);
            $summary = get_post_meta($id, '_book_summary', true);
            $recommendation = books_fetch_recommendation($title);

            $clean_title = preg_replace('/[^A-Za-z0-9 ]/', '', $title);
            $cover_text = urlencode(mb_substr($clean_title, 0, 30));
            $cover_url = "https://via.placeholder.com/150x220?text={$cover_text}";

            echo '<div class="book-card">';
            echo '<div class="card-inner">';
            echo '<div class="card-front">';
            echo '<div class="book-cover" style="background-image:url(' . esc_url($cover_url) . ');"></div>';
            echo '<h3>' . esc_html($title) . '</h3>';
            echo '<p><strong>' . __('Author:', 'books-plugin') . '</strong> ' . esc_html($author) . '</p>';
            echo '<p><strong>' . __('Genres:', 'books-plugin') . '</strong> ' . esc_html(is_array($genres) ? implode(', ', $genres) : '') . '</p>';
            echo '<p><strong>' . __('Year:', 'books-plugin') . '</strong> ' . esc_html($year) . '</p>';
            echo '</div><div class="card-back">';
            echo '<p><strong>' . __('Summary:', 'books-plugin') . '</strong><br>' . esc_html($summary) . '</p>';
            echo '<p><strong>' . __('Recommendation:', 'books-plugin') . '</strong><br>' . esc_html($recommendation) . '</p>';
            echo '</div></div></div>';
        }
        echo '</div>';
        wp_reset_postdata();
    } else {
        echo '<p>' . __('No books found.', 'books-plugin') . '</p>';
    }
    return ob_get_clean();
});

// Enqueue styles
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('books-plugin-style', plugin_dir_url(__FILE__) . 'style.css');
    wp_enqueue_script('books-flip-script', plugin_dir_url(__FILE__) . 'flip.js', [], null, true);
});
