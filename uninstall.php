<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

function slidecrafterreborn_uninstall_site() {
    $ids = get_posts([
        'post_type'   => 'slcr_reborn_slide',
        'post_status' => array_values(get_post_stati()),
        'numberposts' => -1,
        'fields'      => 'ids',
    ]);
    foreach ($ids as $id) {
        wp_delete_post($id, true);
    }
    delete_option('slidecrafterreborn_version');
}

if (is_multisite()) {
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $slidecrafterreborn_site_id) {
        switch_to_blog($slidecrafterreborn_site_id);
        slidecrafterreborn_uninstall_site();
        restore_current_blog();
    }
} else {
    slidecrafterreborn_uninstall_site();
}
