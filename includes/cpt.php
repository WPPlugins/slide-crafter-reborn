<?php
if (!defined('ABSPATH')) exit;

function slidecrafterreborn_register_cpt() {
    if (post_type_exists('slcr_reborn_slide')) {
        slidecrafterreborn_log('CPT slcr_reborn_slide already registered, skipping', 'INFO');
        return;
    }
    $hook = current_filter();
    slidecrafterreborn_log('Attempting to register CPT slcr_reborn_slide on hook: ' . $hook, 'INFO');
    $args = [
        'labels' => [
            'name' => esc_html__('Slides', 'slide-crafter-reborn'),
            'singular_name' => esc_html__('Slide', 'slide-crafter-reborn'),
            'add_new' => esc_html__('Ajouter un slide', 'slide-crafter-reborn'),
            'add_new_item' => esc_html__('Ajouter un nouveau slide', 'slide-crafter-reborn'),
            'edit_item' => esc_html__('Modifier le slide', 'slide-crafter-reborn'),
            'new_item' => esc_html__('Nouveau slide', 'slide-crafter-reborn'),
            'view_item' => esc_html__('Voir le slide', 'slide-crafter-reborn'),
            'all_items' => esc_html__('Tous les slides', 'slide-crafter-reborn'),
        ],
        'public' => true,
        'has_archive' => true,
        'supports' => ['title'],
        'show_in_rest' => false,
        'show_in_menu' => true,
        'menu_position' => 20,
        'menu_icon' => 'dashicons-slides',
        'capability_type' => 'post',
        'map_meta_cap' => true,
        'publicly_queryable' => false,
        'show_ui' => true,
    ];
    $result = register_post_type('slcr_reborn_slide', $args);
    slidecrafterreborn_log('CPT registration args: ' . json_encode($args), 'INFO');
    if (is_wp_error($result)) {
        slidecrafterreborn_log('CPT registration failed with error: ' . $result->get_error_message(), 'ERROR');
    } elseif (post_type_exists('slcr_reborn_slide')) {
        slidecrafterreborn_log('CPT slcr_reborn_slide successfully registered on hook: ' . $hook, 'INFO');
    } else {
        slidecrafterreborn_log('CPT registration failed without specific error', 'ERROR');
    }
    wp_cache_flush();
    flush_rewrite_rules(false);
}
add_action('init', 'slidecrafterreborn_register_cpt', 10);
