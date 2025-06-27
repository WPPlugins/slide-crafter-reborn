<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete all slide posts
$slides = get_posts(['post_type' => 'slcr_reborn_slide', 'numberposts' => -1]);
foreach ($slides as $slide) {
    wp_delete_post($slide->ID, true);
}

// Delete post meta
global $wpdb;
$wpdb->query("DELETE FROM $wpdb->postmeta WHERE meta_key LIKE '_slidecrafterreborn_%'");
