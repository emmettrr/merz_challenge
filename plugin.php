<?php
/*
Plugin Name: Books Plugin
Description: Manage and display books with external microservice integration.
Version: 1.0
Author: Emmett Rushin
*/

// 1. Register Custom Post Type: "Book"
function books_register_post_type() {
    register_post_type('book', [
        'labels' => [
            'name' => 'Books',
            'singular_name' => 'Book',
        ],
        'public' => true,
        'has_archive' => true,
        'supports' => ['title', 'editor', 'thumbnail'],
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
    $genre = get_post_meta($post->ID, '_book_genre', true);
    $author = get_post_meta($post->ID, '_book_author', true);
    $year = get_post_meta($post->ID, '_book_year', true);
    ?>
    <p>
        <label for="book_genre">Genre:</label><br>
        <input type="text" name="book_genre" value="<?php echo esc_attr($genre); ?>" style="width: 100%;" />
    </p>
    <p>
        <label for="book_author">Author:</label><br>
        <input type="text" name="book_author" value="<?php echo esc_attr($author); ?>" style="width: 100%;" />
    </p>
    <p>
        <label for="book_year">Year Published:</label><br>
        <input type="number" name="book_year" value="<?php echo esc_attr($year); ?>" style="width: 100%;" />
    </p>
    <?php
}

function books_save_meta_box($post_id) {
    if (array_key_exists('book_genre', $_POST)) {
        update_post_meta($post_id, '_book_genre', sanitize_text_field($_POST['book_genre']));
    }

    if (array_key_exists('book_author', $_POST)) {
        update_post_meta($post_id, '_book_author', sanitize_text_field($_POST['book_author']));
    }

    if (array_key_exists('book_year', $_POST)) {
        update_post_meta($post_id, '_book_year', intval($_POST['book_year']));
    }
}
add_action('save_post', 'books_save_meta_box');

// 3. Fetch Book Cover from Open Library
function get_book_cover_url($title) {
    $search_url = 'https://openlibrary.org/search.json?title=' . urlencode($title);
    $response = wp_remote_get($search_url);

    if (is_wp_error($response)) {
        return '';
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if (!empty($data['docs'][0]['cover_i'])) {
        $cover_id = $data['docs'][0]['cover_i'];
        return "https://covers.openlibrary.org/b/id/{$cover_id}-M.jpg";
    }

    return '';
}

// 4. Call Laravel Microservice to Get Book Recommendation
function books_fetch_recommendation($book_name) {
    $url = 'http://127.0.0.1:8000/api/recommendation?title=' . urlencode($book_name);

    $response = wp_remote_get($url);

    if (is_wp_error($response)) {
        return 'No recommendation available.';
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    return isset($data['recommendation']) ? $data['recommendation'] : 'No data returned.';
}

// 5. Display Books in Cards with Cover on Left
function books_display_books() {
    $query = new WP_Query(['post_type' => 'book']);
    ob_start();

    if ($query->have_posts()) {
        echo '<div class="books-grid">';
        while ($query->have_posts()) {
            $query->the_post();

            $title = get_the_title();
            $cover_url = get_book_cover_url($title);
            $genre = get_post_meta(get_the_ID(), '_book_genre', true);
            $author = get_post_meta(get_the_ID(), '_book_author', true);
            $year = get_post_meta(get_the_ID(), '_book_year', true);
            $recommendation = books_fetch_recommendation($title);

            echo '<div class="book-card">';

            if (!empty($cover_url)) {
                echo '<div class="book-cover">';
                echo '<img src="' . esc_url($cover_url) . '" alt="' . esc_attr($title) . ' cover" />';
                echo '</div>';
            }

            echo '<div class="book-info">';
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

            echo '</div>'; // .book-info
            echo '</div>'; // .book-card
        }
        echo '</div>';
        wp_reset_postdata();
    } else {
        echo '<p>No books found.</p>';
    }

    return ob_get_clean();
}
add_shortcode('display_books', 'books_display_books');

// 6. Enqueue Styles
function books_plugin_enqueue_styles() {
    wp_enqueue_style('books-plugin-style', plugin_dir_url(__FILE__) . 'style.css');
}
add_action('wp_enqueue_scripts', 'books_plugin_enqueue_styles');