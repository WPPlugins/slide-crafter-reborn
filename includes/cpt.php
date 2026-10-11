<?php
if (!defined('ABSPATH')) exit;

function slidecrafterreborn_register_cpt() {
    if (post_type_exists('slcr_reborn_slide')) {
        return;
    }
    register_post_type('slcr_reborn_slide', [
        'labels' => [
            'name'               => esc_html__('Slides', 'slide-crafter-reborn'),
            'singular_name'      => esc_html__('Slide', 'slide-crafter-reborn'),
            'menu_name'          => esc_html__('Slides', 'slide-crafter-reborn'),
            'add_new'            => esc_html__('Add New Slide', 'slide-crafter-reborn'),
            'add_new_item'       => esc_html__('Add New Slide', 'slide-crafter-reborn'),
            'edit_item'          => esc_html__('Edit Slide', 'slide-crafter-reborn'),
            'new_item'           => esc_html__('New Slide', 'slide-crafter-reborn'),
            'view_item'          => esc_html__('View Slide', 'slide-crafter-reborn'),
            'all_items'          => esc_html__('All Slides', 'slide-crafter-reborn'),
            'search_items'       => esc_html__('Search Slides', 'slide-crafter-reborn'),
            'not_found'          => esc_html__('No slides found.', 'slide-crafter-reborn'),
            'not_found_in_trash' => esc_html__('No slides found in the Trash.', 'slide-crafter-reborn'),
        ],
        // Sliders are only ever shown through the shortcode or the block: no public URLs.
        'public'              => false,
        'publicly_queryable'  => false,
        'exclude_from_search' => true,
        'has_archive'         => false,
        'rewrite'             => false,
        'query_var'           => false,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'show_in_nav_menus'   => false,
        'show_in_rest'        => false,
        'supports'            => ['title'],
        'menu_position'       => 20,
        'menu_icon'           => 'dashicons-slides',
        'capability_type'     => 'post',
        'map_meta_cap'        => true,
    ]);
}
add_action('init', 'slidecrafterreborn_register_cpt', 10);
