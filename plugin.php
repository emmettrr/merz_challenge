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
        'supports' => ['title', 'editor'],
        'menu_position' => 5,
        'show_in_rest' => true,
    ]);
}
add_action('init', 'books_register_post_type');


// 2. Add Custom Meta Box for Book Genre
function books_add_meta_boxes() {
    add_meta_box('book_details', 'Book Details', 'books_render_meta_box', 'book', 'normal', 'default');
}
add_action('add_meta_boxes', 'books_add_meta_boxes');

function books_render_meta_box($post) {
    $genre = get_post_meta($post->ID, '_book_genre', true);
    ?>
    <label for="book_genre">Genre:</label>
    <input type="text" name="book_genre" value="<?php echo esc_attr($genre); ?>" style="width: 100%;" />
    <?php
}

function books_save_meta_box($post_id) {
    if (array_key_exists('book_genre', $_POST)) {
        update_post_meta($post_id, '_book_genre', sanitize_text_field($_POST['book_genre']));
    }
}
add_action('save_post', 'books_save_meta_box');