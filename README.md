# Books Plugin for WordPress

This plugin creates a custom post type called "Books" in WordPress. It allows users to manage books with attributes such as name and genre, and it connects to a Laravel-based microservice to retrieve book recommendations.

---

## Features

- Custom Post Type: `book`
- Admin interface to add/edit books
- Custom field for book genre
- Shortcode `[display_books]` to display books on the front end
- Integration with a Laravel microservice that returns book recommendations

---

## Setup Instructions

1. Copy the `merz-challenge` folder into the `wp-content/plugins/` directory of your WordPress installation.
2. Ensure the main plugin file is named `plugin.php`.
3. Log into the WordPress admin dashboard and activate "Books Plugin" under the Plugins menu.
4. Use the "Books" menu in the admin area to add new books.
5. Create or edit a page and insert the shortcode `[display_books]` to display books and recommendations.

---

## Microservice API Requirements

This plugin expects a Laravel-based microservice that accepts a book title and returns a recommendation in JSON format.