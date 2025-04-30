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
    $selected_genres = get_post_meta($post->ID, '_book_genres', true);
    if (!is_array($selected_genres)) {
        $selected_genres = [];
    }

    $all_genres = [
        'Fantasy', 'Science Fiction', 'Romance', 'Mystery', 'Thriller',
        'Historical', 'Non-Fiction', 'Young Adult', 'Horror', 'Biography'
    ];

    echo '<p><label for="book_genres">Genres:</label><br>';
    echo '<select name="book_genres[]" multiple style="width: 100%; height: 100px;">';

    foreach ($all_genres as $genre) {
        $selected = in_array($genre, $selected_genres) ? 'selected' : '';
        echo '<option value="' . esc_attr($genre) . '" ' . $selected . '>' . esc_html($genre) . '</option>';
    }

    echo '</select></p>';

    $author = get_post_meta($post->ID, '_book_author', true);
    $year = get_post_meta($post->ID, '_book_year', true);

    echo '<p><label for="book_author">Author:</label><br>';
    echo '<input type="text" name="book_author" value="' . esc_attr($author) . '" style="width: 100%;" /></p>';

    echo '<p><label for="book_year">Year Published:</label><br>';
    echo '<input type="number" name="book_year" value="' . esc_attr($year) . '" style="width: 100%;" /></p>';
}

function books_save_meta_box($post_id) {
    if (isset($_POST['book_genres']) && is_array($_POST['book_genres'])) {
        $genres = array_map('sanitize_text_field', $_POST['book_genres']);
        update_post_meta($post_id, '_book_genres', $genres);
    } else {
        delete_post_meta($post_id, '_book_genres');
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
            $genres = get_post_meta(get_the_ID(), '_book_genres', true);
            $genre_text = is_array($genres) ? implode(', ', $genres) : '';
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

            if (!empty($genre_text)) {
                echo '<p><strong>Genres:</strong> ' . esc_html($genre_text) . '</p>';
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