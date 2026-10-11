<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

$slidecrafterreborn_ids = get_posts([
    'post_type'   => 'slcr_reborn_slide',
    'post_status' => array_values(get_post_stati()),
    'numberposts' => -1,
    'fields'      => 'ids',
]);
foreach ($slidecrafterreborn_ids as $slidecrafterreborn_id) {
    wp_delete_post($slidecrafterreborn_id, true);
}
delete_option('slidecrafterreborn_version');
