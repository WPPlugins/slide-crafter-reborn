<?php
/**
 * Export / import a slider as a zip: slider.json + images/.
 *
 * Images in the cards are relative paths (images/logo.png). Import sends each
 * file through the media library, rewrites those paths, and creates a new slider.
 * SVG is kept as-is; if this site refuses it, the file is skipped and named in
 * the result.
 */
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Package format this build reads and writes.
 */
function slidecrafterreborn_portable_schema() {
    return 1;
}

/**
 * File types allowed inside images/. SVG is included; WordPress may still refuse it on upload.
 *
 * @return string[]
 */
function slidecrafterreborn_portable_extensions() {
    return ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
}

/**
 * @return array{basedir: string, baseurl: string}|null
 */
function slidecrafterreborn_portable_uploads() {
    $uploads = wp_upload_dir();
    if (!empty($uploads['error']) || empty($uploads['basedir']) || empty($uploads['baseurl'])) {
        return null;
    }
    $real = realpath($uploads['basedir']);
    if ($real === false || !is_dir($real)) {
        return null;
    }
    return [
        'basedir' => wp_normalize_path($real),
        'baseurl' => $uploads['baseurl'],
    ];
}

/**
 * Local filesystem for temp files. Does not ask for FTP credentials.
 *
 * @return WP_Filesystem_Direct|null
 */
function slidecrafterreborn_portable_fs() {
    require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
    $fs = new WP_Filesystem_Direct(false);
    return ($fs && $fs->connect()) ? $fs : null;
}

/**
 * Resolve an upload URL to a real file inside the uploads directory.
 */
function slidecrafterreborn_portable_local_file($url) {
    $uploads = slidecrafterreborn_portable_uploads();
    if (!$uploads) {
        return '';
    }
    $url = html_entity_decode(trim((string) $url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    foreach (['#', '?'] as $cut) {
        $pos = strpos($url, $cut);
        if ($pos !== false) {
            $url = substr($url, 0, $pos);
        }
    }
    if ($url === '' || preg_match('#^(data:|blob:)#i', $url)) {
        return '';
    }

    $candidates = [$url];
    if (strpos($url, '//') === 0) {
        $candidates[] = 'https:' . $url;
        $candidates[] = 'http:' . $url;
    }
    $matched = '';
    foreach ($candidates as $candidate) {
        foreach (['https', 'http'] as $url_scheme) {
            $candidate_s = set_url_scheme($candidate, $url_scheme);
            foreach (['https', 'http'] as $base_scheme) {
                $base = set_url_scheme($uploads['baseurl'], $base_scheme);
                $prefix = trailingslashit($base);
                if (stripos($candidate_s, $prefix) !== 0) {
                    continue;
                }
                $matched = rawurldecode(substr($candidate_s, strlen($base)));
                break 3;
            }
        }
    }
    if ($matched === '' || strpos($matched, '..') !== false) {
        return '';
    }
    $full = $uploads['basedir'] . wp_normalize_path($matched);
    $real = realpath($full);
    if ($real === false || !is_file($real)) {
        return '';
    }
    $real = wp_normalize_path($real);
    if (strpos($real, $uploads['basedir'] . '/') !== 0) {
        return '';
    }
    $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
    if (!in_array($ext, slidecrafterreborn_portable_extensions(), true)) {
        return '';
    }
    return $real;
}

/**
 * Safe archive name for a local file. Empty when the name cannot be made safe.
 *
 * @param array<string,string> $used Relative name => source path.
 */
function slidecrafterreborn_portable_filename($path, $used) {
    $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $stem = pathinfo(sanitize_file_name(wp_basename($path)), PATHINFO_FILENAME);
    $stem = preg_replace('/[^A-Za-z0-9._-]/', '', (string) $stem);
    if (!is_string($stem) || $stem === '' || $stem === '.' || $stem === '..') {
        $stem = 'image';
    }
    $stem = substr($stem, 0, 80);
    $name = $stem . '.' . $ext;
    $n    = 2;
    while (isset($used[$name]) && $used[$name] !== $path) {
        $name = $stem . '-' . $n . '.' . $ext;
        $n++;
        if ($n > 500) {
            return '';
        }
    }
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,180}$/', $name)) {
        return '';
    }
    return $name;
}

/**
 * Rewrite src / srcset. The callback receives the decoded URL and returns a replacement, or null to keep it.
 *
 * @param callable $callback
 */
function slidecrafterreborn_portable_map_urls($html, $callback) {
    $mapped = preg_replace_callback(
        '/(^|[\s])(src|srcset)(\s*=\s*)(["\'])([^"\']*)\4/i',
        function ($matches) use ($callback) {
            $attr = strtolower($matches[2]);
            $raw  = $matches[5];
            if ($attr === 'src') {
                $next = $callback(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $value = ($next === null) ? $raw : $next;
                return $matches[1] . $matches[2] . $matches[3] . $matches[4] . $value . $matches[4];
            }
            $parts = array_map('trim', explode(',', $raw));
            foreach ($parts as $index => $part) {
                if ($part === '') {
                    continue;
                }
                $bits = preg_split('/\s+/', $part, 2);
                $url  = html_entity_decode($bits[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $next = $callback($url);
                if ($next !== null) {
                    $bits[0] = $next;
                    $parts[$index] = implode(' ', $bits);
                }
            }
            return $matches[1] . $matches[2] . $matches[3] . $matches[4] . implode(', ', $parts) . $matches[4];
        },
        (string) $html
    );
    return is_string($mapped) ? $mapped : (string) $html;
}

/**
 * Build the zip bytes for one saved slider.
 *
 * @return string|WP_Error
 */
function slidecrafterreborn_portable_export_zip($post_id) {
    if (!class_exists('ZipArchive')) {
        return new WP_Error('scr_no_zip', __('Zip support is missing on this server.', 'slide-crafter-reborn'));
    }
    $fs = slidecrafterreborn_portable_fs();
    if (!$fs) {
        return new WP_Error('scr_no_fs', __('The package could not be written.', 'slide-crafter-reborn'));
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';

    $slide   = slidecrafterreborn_get_slide($post_id);
    $files   = [];
    $used    = [];
    $cards   = [];
    $total   = 0;
    $too_big = false;
    foreach ($slide['cards'] as $card) {
        $card = slidecrafterreborn_portable_map_urls($card, function ($url) use (&$files, &$used, &$total, &$too_big, $fs) {
            $path = slidecrafterreborn_portable_local_file($url);
            if ($path === '') {
                return null;
            }
            foreach ($files as $rel => $info) {
                if ($info['path'] === $path) {
                    return $rel;
                }
            }
            $name = slidecrafterreborn_portable_filename($path, $used);
            if ($name === '') {
                return null;
            }
            $bytes = $fs->get_contents($path);
            if (!is_string($bytes) || $bytes === '') {
                return null;
            }
            if (strlen($bytes) > 8 * MB_IN_BYTES || $total + strlen($bytes) > 32 * MB_IN_BYTES) {
                $too_big = true;
                return null;
            }
            $total += strlen($bytes);
            $rel = 'images/' . $name;
            $used[$name] = $path;
            $files[$rel] = ['path' => $path, 'bytes' => $bytes];
            return $rel;
        });
        $card = slidecrafterreborn_sanitize_card_html($card);
        if (trim($card) !== '') {
            $cards[] = $card;
        }
    }
    if ($too_big) {
        return new WP_Error('scr_zip_size', __('The package is too large.', 'slide-crafter-reborn'));
    }

    $package = [
        'schema_version' => slidecrafterreborn_portable_schema(),
        'title'          => $slide['title'],
        'settings'       => $slide['settings'],
        'cards'          => $cards,
    ];
    $json = wp_json_encode($package, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if (!is_string($json)) {
        return new WP_Error('scr_json', __('The package could not be written.', 'slide-crafter-reborn'));
    }

    $tmp = wp_tempnam('scr-export.zip');
    if (!$tmp) {
        return new WP_Error('scr_tmp', __('The package could not be written.', 'slide-crafter-reborn'));
    }
    wp_delete_file($tmp);
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE) !== true) {
        return new WP_Error('scr_zip_open', __('The package could not be written.', 'slide-crafter-reborn'));
    }
    $zip->addFromString('slider.json', $json);
    foreach ($files as $rel => $info) {
        $zip->addFromString($rel, $info['bytes']);
    }
    $zip->close();
    $bytes = $fs->get_contents($tmp);
    wp_delete_file($tmp);
    if (!is_string($bytes) || $bytes === '') {
        return new WP_Error('scr_zip_read', __('The package could not be written.', 'slide-crafter-reborn'));
    }
    return $bytes;
}

/**
 * Archive entry we are willing to read. Directory junk from some zip tools is ignored by the caller.
 *
 * @return string Empty when the entry must be rejected.
 */
function slidecrafterreborn_portable_entry_name($name) {
    $name = str_replace('\\', '/', (string) $name);
    if ($name === 'slider.json') {
        return $name;
    }
    if (!preg_match('#^images/([A-Za-z0-9][A-Za-z0-9._-]{0,180})$#', $name, $matches)) {
        return '';
    }
    $base = $matches[1];
    if ($base === '.' || $base === '..') {
        return '';
    }
    $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
    if (!in_array($ext, slidecrafterreborn_portable_extensions(), true)) {
        return '';
    }
    return $name;
}

/**
 * @return bool
 */
function slidecrafterreborn_portable_skip_entry($name) {
    $name = str_replace('\\', '/', (string) $name);
    if ($name === '' || substr($name, -1) === '/') {
        return true;
    }
    if (strpos($name, '__MACOSX/') === 0 || basename($name) === '.DS_Store') {
        return true;
    }
    return false;
}

/**
 * Attachment already stored for these exact bytes, or 0.
 */
function slidecrafterreborn_portable_attachment_by_hash($hash) {
    $ids = get_posts([
        'post_type'              => 'attachment',
        'post_status'            => 'inherit',
        'posts_per_page'         => 1,
        'fields'                 => 'ids',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'meta_query'             => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one indexed lookup of a hash we wrote
            [
                'key'   => '_slidecrafterreborn_sha256',
                'value' => $hash,
            ],
        ],
    ]);
    if (empty($ids)) {
        return 0;
    }
    $file = get_attached_file((int) $ids[0]);
    if (!$file || !is_file($file)) {
        return 0;
    }
    return (int) $ids[0];
}

/**
 * Send one packed image through the media library.
 *
 * @return string|WP_Error Attachment URL, or an error when this site refuses the file.
 */
function slidecrafterreborn_portable_sideload($filename, $bytes) {
    $hash = hash('sha256', $bytes);
    $existing = slidecrafterreborn_portable_attachment_by_hash($hash);
    if ($existing) {
        $url = wp_get_attachment_url($existing);
        if (is_string($url) && $url !== '') {
            return $url;
        }
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $tmp = wp_tempnam($filename);
    if (!$tmp) {
        return new WP_Error('scr_tmp', __('The package could not be written.', 'slide-crafter-reborn'));
    }
    $fs = slidecrafterreborn_portable_fs();
    // A mode is required. Omitted, put_contents() chmods with FS_CHMOD_FILE, which exists only after WP_Filesystem().
    $mode = defined('FS_CHMOD_FILE') ? FS_CHMOD_FILE : 0644;
    if (!$fs || !$fs->put_contents($tmp, $bytes, $mode)) {
        wp_delete_file($tmp);
        return new WP_Error('scr_tmp', __('The package could not be written.', 'slide-crafter-reborn'));
    }

    $id = media_handle_sideload([
        'name'     => $filename,
        'tmp_name' => $tmp,
    ], 0);
    if (is_wp_error($id)) {
        if (is_file($tmp)) {
            wp_delete_file($tmp);
        }
        return $id;
    }
    update_post_meta($id, '_slidecrafterreborn_sha256', $hash);
    $url = wp_get_attachment_url($id);
    if (!is_string($url) || $url === '') {
        return new WP_Error('scr_url', __('The package could not be written.', 'slide-crafter-reborn'));
    }
    return $url;
}

/**
 * Read a validated zip into a package array and a map of images/name => bytes.
 *
 * @return array{package: array, images: array<string,string>}|WP_Error
 */
function slidecrafterreborn_portable_read_zip($path) {
    if (!class_exists('ZipArchive')) {
        return new WP_Error('scr_no_zip', __('Zip support is missing on this server.', 'slide-crafter-reborn'));
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return new WP_Error('scr_zip_open', __('The package is not a valid slider file.', 'slide-crafter-reborn'));
    }

    $max_files = 80;
    $max_file  = 8 * MB_IN_BYTES;
    $max_total = 32 * MB_IN_BYTES;
    if ($zip->numFiles > $max_files) {
        $zip->close();
        return new WP_Error('scr_zip_size', __('The package is too large.', 'slide-crafter-reborn'));
    }

    $json   = '';
    $images = [];
    $total  = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $stat = $zip->statIndex($i);
        if (!is_array($stat) || empty($stat['name'])) {
            $zip->close();
            return new WP_Error('scr_zip_entry', __('The package is not a valid slider file.', 'slide-crafter-reborn'));
        }
        if (slidecrafterreborn_portable_skip_entry($stat['name'])) {
            continue;
        }
        $name = slidecrafterreborn_portable_entry_name($stat['name']);
        if ($name === '') {
            $zip->close();
            return new WP_Error('scr_zip_entry', __('The package is not a valid slider file.', 'slide-crafter-reborn'));
        }
        $size = isset($stat['size']) ? (int) $stat['size'] : 0;
        if ($size < 0 || $size > $max_file) {
            $zip->close();
            return new WP_Error('scr_zip_size', __('The package is too large.', 'slide-crafter-reborn'));
        }
        $total += $size;
        if ($total > $max_total) {
            $zip->close();
            return new WP_Error('scr_zip_size', __('The package is too large.', 'slide-crafter-reborn'));
        }
        $bytes = $zip->getFromIndex($i);
        if (!is_string($bytes) || strlen($bytes) > $max_file) {
            $zip->close();
            return new WP_Error('scr_zip_size', __('The package is too large.', 'slide-crafter-reborn'));
        }
        if ($name === 'slider.json') {
            $json = $bytes;
        } else {
            $images[$name] = $bytes;
        }
    }
    $zip->close();

    if ($json === '' || strlen($json) > 2 * MB_IN_BYTES) {
        return new WP_Error('scr_json', __('No slider data in this package.', 'slide-crafter-reborn'));
    }
    $package = json_decode($json, true);
    if (!is_array($package) || json_last_error() !== JSON_ERROR_NONE || !isset($package['schema_version'])) {
        return new WP_Error('scr_json', __('The package is not a valid slider file.', 'slide-crafter-reborn'));
    }
    if ((int) $package['schema_version'] !== slidecrafterreborn_portable_schema()) {
        return new WP_Error('scr_schema', __('This package uses a format this version does not read.', 'slide-crafter-reborn'));
    }
    return ['package' => $package, 'images' => $images];
}

/**
 * Create a new slider from a package. Images WordPress refuses are listed in warnings.
 *
 * @param array{package: array, images: array<string,string>} $read
 * @return array{id: int, warnings: string[]}|WP_Error
 */
function slidecrafterreborn_portable_import_package($read) {
    $package  = $read['package'];
    $images   = $read['images'];
    $settings = slidecrafterreborn_clean_settings(
        isset($package['settings']) && is_array($package['settings']) ? $package['settings'] : [],
        slidecrafterreborn_default_settings()
    );
    $raw_cards = isset($package['cards']) && is_array($package['cards']) ? $package['cards'] : [];

    $needed = [];
    foreach ($raw_cards as $card) {
        if (!is_string($card)) {
            continue;
        }
        slidecrafterreborn_portable_map_urls($card, function ($url) use (&$needed) {
            if (preg_match('#^images/[A-Za-z0-9][A-Za-z0-9._-]{0,180}$#', $url)) {
                $needed[$url] = true;
            }
            return null;
        });
    }

    $warnings = [];
    $map      = [];
    foreach (array_keys($needed) as $rel) {
        if (!isset($images[$rel]) || $images[$rel] === '') {
            $warnings[] = sprintf(
                /* translators: %s: path inside the package, e.g. images/logo.png */
                __('Missing image in the package: %s', 'slide-crafter-reborn'),
                $rel
            );
            continue;
        }
        $filename = substr($rel, strlen('images/'));
        $stored   = slidecrafterreborn_portable_sideload($filename, $images[$rel]);
        if (is_wp_error($stored)) {
            $warnings[] = sprintf(
                /* translators: 1: filename, 2: reason from WordPress */
                __('Image not imported: %1$s (%2$s)', 'slide-crafter-reborn'),
                $filename,
                $stored->get_error_message()
            );
            continue;
        }
        $map[$rel] = $stored;
    }

    $cards = [];
    foreach (array_slice($raw_cards, 0, slidecrafterreborn_max_cards()) as $card) {
        if (!is_string($card)) {
            continue;
        }
        $card = slidecrafterreborn_portable_map_urls($card, function ($url) use ($map) {
            if (!isset($map[$url])) {
                return null;
            }
            $safe = esc_url($map[$url]);
            return $safe !== '' ? $safe : null;
        });
        $card = slidecrafterreborn_sanitize_card_html($card);
        if (trim($card) !== '') {
            $cards[] = $card;
        }
    }

    if ($settings['source_type'] === 'manual' && empty($cards)) {
        return new WP_Error('scr_cards', __('No slider data in this package.', 'slide-crafter-reborn'));
    }
    if ($settings['source_type'] !== 'manual') {
        $warnings[] = __('Posts and products are not copied, only the settings.', 'slide-crafter-reborn');
    }

    $title = isset($package['title']) ? sanitize_text_field((string) $package['title']) : '';
    if ($title === '') {
        $title = __('Imported slider', 'slide-crafter-reborn');
    }
    $title = mb_substr($title, 0, 200);

    $new_id = wp_insert_post([
        'post_type'   => 'slcr_reborn_slide',
        'post_status' => 'publish',
        'post_title'  => wp_slash($title),
    ], true);
    if (is_wp_error($new_id)) {
        return $new_id;
    }
    slidecrafterreborn_store_slide_data($new_id, $title, [
        'cards'    => $cards,
        'settings' => $settings,
    ]);

    return [
        'id'       => (int) $new_id,
        'warnings' => $warnings,
    ];
}

/**
 * Download handler.
 */
function slidecrafterreborn_portable_export_action() {
    $post_id = isset($_GET['post']) ? absint($_GET['post']) : 0;
    check_admin_referer('slidecrafterreborn_export_' . $post_id);
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'slcr_reborn_slide' || !current_user_can('edit_post', $post_id)) {
        wp_die(esc_html__('You are not allowed to export this slider.', 'slide-crafter-reborn'), '', ['response' => 403]);
    }
    $zip = slidecrafterreborn_portable_export_zip($post_id);
    if (is_wp_error($zip)) {
        wp_die(esc_html($zip->get_error_message()), '', ['response' => 500, 'back_link' => true]);
    }
    $slug = sanitize_file_name(sanitize_title($post->post_title));
    if ($slug === '') {
        $slug = 'slider';
    }
    $filename = $slug . '.scr.zip';
    nocache_headers();
    header('Content-Type: application/zip');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . (string) strlen($zip));
    echo $zip; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary zip, not HTML
    exit;
}
add_action('admin_post_slidecrafterreborn_export', 'slidecrafterreborn_portable_export_action');

/**
 * Upload handler. Always creates a new slider.
 */
function slidecrafterreborn_portable_import_action() {
    if (!current_user_can('edit_posts') || !current_user_can('upload_files')) {
        wp_die(esc_html__('You are not allowed to import a slider.', 'slide-crafter-reborn'), '', ['response' => 403]);
    }
    check_admin_referer('slidecrafterreborn_import');

    if (empty($_FILES['scr_package']) || !is_array($_FILES['scr_package'])) {
        wp_die(esc_html__('The package is not a valid slider file.', 'slide-crafter-reborn'), '', ['response' => 400, 'back_link' => true]);
    }
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- uploaded file, checked with is_uploaded_file()
    $file = $_FILES['scr_package'];
    if (!isset($file['tmp_name'], $file['error'], $file['size']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
        wp_die(esc_html__('The package is not a valid slider file.', 'slide-crafter-reborn'), '', ['response' => 400, 'back_link' => true]);
    }
    $tmp = $file['tmp_name'];
    if (!is_string($tmp) || !is_uploaded_file($tmp)) {
        wp_die(esc_html__('The package is not a valid slider file.', 'slide-crafter-reborn'), '', ['response' => 400, 'back_link' => true]);
    }
    $max = (int) wp_max_upload_size();
    if ($max > 0 && (int) $file['size'] > $max) {
        wp_die(esc_html__('The package is too large.', 'slide-crafter-reborn'), '', ['response' => 400, 'back_link' => true]);
    }

    $read = slidecrafterreborn_portable_read_zip($tmp);
    if (is_wp_error($read)) {
        wp_die(esc_html($read->get_error_message()), '', ['response' => 400, 'back_link' => true]);
    }
    $result = slidecrafterreborn_portable_import_package($read);
    if (is_wp_error($result)) {
        wp_die(esc_html($result->get_error_message()), '', ['response' => 400, 'back_link' => true]);
    }

    set_transient('slidecrafterreborn_import_' . get_current_user_id(), $result, MINUTE_IN_SECONDS);
    wp_safe_redirect(admin_url('post.php?post=' . (int) $result['id'] . '&action=edit'));
    exit;
}
add_action('admin_post_slidecrafterreborn_import', 'slidecrafterreborn_portable_import_action');

/**
 * Import control on the slides list, and the result of the last import.
 */
function slidecrafterreborn_portable_notices() {
    if (!is_admin()) {
        return;
    }
    $notice = get_transient('slidecrafterreborn_import_' . get_current_user_id());
    if (is_array($notice)) {
        delete_transient('slidecrafterreborn_import_' . get_current_user_id());
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Slider imported.', 'slide-crafter-reborn') . '</p></div>';
        if (!empty($notice['warnings']) && is_array($notice['warnings'])) {
            echo '<div class="notice notice-warning"><ul class="scr-import-warnings">';
            foreach ($notice['warnings'] as $warning) {
                if (!is_string($warning) || $warning === '') {
                    continue;
                }
                echo '<li>' . esc_html($warning) . '</li>';
            }
            echo '</ul></div>';
        }
    }

    global $pagenow, $typenow;
    if ($pagenow !== 'edit.php' || $typenow !== 'slcr_reborn_slide') {
        return;
    }
    if (!current_user_can('edit_posts') || !current_user_can('upload_files')) {
        return;
    }
    ?>
    <div class="scr-import">
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
            <?php wp_nonce_field('slidecrafterreborn_import'); ?>
            <input type="hidden" name="action" value="slidecrafterreborn_import" />
            <label for="scr-import-file"><?php esc_html_e('Import a slider', 'slide-crafter-reborn'); ?></label>
            <p class="description"><?php esc_html_e('A new slider is created from the zip.', 'slide-crafter-reborn'); ?></p>
            <input type="file" id="scr-import-file" name="scr_package" accept=".zip,application/zip" required />
            <?php submit_button(__('Import', 'slide-crafter-reborn'), 'secondary', 'submit', false); ?>
        </form>
    </div>
    <?php
}
add_action('admin_notices', 'slidecrafterreborn_portable_notices');

/**
 * Export URL for a slider the current user can edit.
 */
function slidecrafterreborn_portable_export_url($post_id) {
    return wp_nonce_url(
        admin_url('admin-post.php?action=slidecrafterreborn_export&post=' . (int) $post_id),
        'slidecrafterreborn_export_' . (int) $post_id
    );
}
