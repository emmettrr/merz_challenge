<?php
/*
Plugin Name: Books Plugin
Description: Manage and display books with external microservice integration.
Version: 1.0
Author: Emmett Rushin
*/

load_plugin_textdomain('books-plugin', false, dirname(plugin_basename(__FILE__)) . '/languages');

// 1. Register Custom Post Type: "Book"
function books_register_post_type() {
    register_post_type('book', [
        'labels' => [
            'name' => 'Books',
            'singular_name' => 'Book',
        ],
        'public' => true,
        'has_archive' => true,
        'supports' => ['title', 'editor'],
        'menu_position' => 5,
        'show_in_rest' => true,
    ]);
}
add_action('init', 'books_register_post_type');

// 2. Add Custom Meta Boxes (Genre, Author, Year)
function books_add_meta_boxes() {
    add_meta_box('book_details', 'Book Details', 'books_render_meta_box', 'book', 'normal', 'default');
}
add_action('add_meta_boxes', 'books_add_meta_boxes');

function books_render_meta_box($post) {
    $genre  = get_post_meta($post->ID, '_book_genre', true);
    $author = get_post_meta($post->ID, '_book_author', true);
    $year   = get_post_meta($post->ID, '_book_year', true);

    wp_nonce_field('books_save_meta_box', 'books_meta_box_nonce');
    ?>
    <p>
    <label for="book_genre"><?php echo esc_html__('Genre:', 'books-plugin'); ?></label><br>
    <select id="book_genre" name="book_genre" style="width: 100%;">
        <?php
        $genres = [
            'Fantasy', 'Science Fiction', 'Mystery', 'Thriller', 'Romance', 'Historical Fiction',
            'Horror', 'Non-Fiction', 'Biography', 'Self-Help', 'Young Adult', 'Children’s'
        ];

        foreach ($genres as $g) {
            echo '<option value="' . esc_attr($g) . '"' . selected($genre, $g, false) . '>' . esc_html($g) . '</option>';
        }
        ?>
    </select>
</p>
    <p>
        <label for="book_author"><?php echo esc_html__('Author:', 'books-plugin'); ?></label><br>
        <input type="text" id="book_author" name="book_author" value="<?php echo esc_attr($author); ?>" style="width: 100%;" />
    </p>
    <p>
        <label for="book_year"><?php echo esc_html__('Year Published:', 'books-plugin'); ?></label><br>
        <input type="number" id="book_year" name="book_year" value="<?php echo esc_attr($year); ?>" style="width: 100%;" />
    </p>
    <?php
}

function books_save_meta_box($post_id) {
    if (!isset($_POST['books_meta_box_nonce']) || 
        !wp_verify_nonce($_POST['books_meta_box_nonce'], 'books_save_meta_box')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    if (isset($_POST['book_genre'])) {
        update_post_meta($post_id, '_book_genre', sanitize_text_field($_POST['book_genre']));
    }

    if (isset($_POST['book_author'])) {
        update_post_meta($post_id, '_book_author', sanitize_text_field($_POST['book_author']));
    }

    if (isset($_POST['book_year'])) {
        update_post_meta($post_id, '_book_year', intval($_POST['book_year']));
    }
}

add_action('save_post', 'books_save_meta_box');

// 3. Call Laravel Microservice to Get Book Recommendation
function books_fetch_recommendation($book_name) {
    $url = 'https://b2f9-174-99-103-62.ngrok-free.app/api/recommendation?title=' . urlencode($book_name);

    $response = wp_remote_get($url);

    if (is_wp_error($response)) {
        error_log('WP ERROR: ' . $response->get_error_message());
        return 'No recommendation available (API error)';
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    error_log('RESPONSE BODY: ' . $body); //

    return isset($data['recommendation']) ? $data['recommendation'] : 'No data returned.';
}

// 4. Display Books in Clean Card Layout
function books_display_books() {
    $query = new WP_Query(['post_type' => 'book']);
    ob_start();

    if ($query->have_posts()) {
        echo '<div class="books-grid">';
        while ($query->have_posts()) {
            $query->the_post();

            $title = get_the_title();
            $genre = get_post_meta(get_the_ID(), '_book_genre', true);
            $author = get_post_meta(get_the_ID(), '_book_author', true);
            $year = get_post_meta(get_the_ID(), '_book_year', true);
            $recommendation = books_fetch_recommendation($title);

            echo '<div class="book-card">';
            echo '<h3>' . esc_html($title) . '</h3>';

            if (!empty($author)) {
                echo '<p><strong>Author:</strong> ' . esc_html($author) . '</p>';
            }

            if (!empty($genre)) {
                echo '<p><strong>Genre:</strong> ' . esc_html($genre) . '</p>';
            }

            if (!empty($year)) {
                echo '<p><strong>Year Published:</strong> ' . esc_html($year) . '</p>';
            }

            if (!empty($recommendation)) {
                echo '<p><strong>Recommendation:</strong><br>' . esc_html($recommendation) . '</p>';
            }

            echo '</div>';
        }
        echo '</div>';
        wp_reset_postdata();
    } else {
        echo '<p>No books found.</p>';
    }

    return ob_get_clean();
}
add_shortcode('display_books', 'books_display_books');

// 5. Enqueue Styles
function books_plugin_enqueue_styles() {
    wp_enqueue_style('books-plugin-style', plugin_dir_url(__FILE__) . 'style.css');
}
add_action('wp_enqueue_scripts', 'books_plugin_enqueue_styles');