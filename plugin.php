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

