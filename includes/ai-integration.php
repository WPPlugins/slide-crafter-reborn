<?php
/**
 * AI Integration for Slide Crafter Reborn
 * Compatible with the WordPress "AI" plugin (wordpress.org/plugins/ai)
 * Uses the wp-ai-client bundled in WordPress 7.0+ via wp_ai_client_prompt()
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Check if a configured AI connector is available and ready.
 * wp_supports_ai() is the canonical check from WordPress 7.0+ / the AI plugin.
 * wp_ai_client_prompt() is the actual entry point (bundled in WP 7.0+).
 */
function slidecrafterreborn_ai_is_available() {
    // wp_supports_ai() returns true only when at least one connector
    // is installed, active, and has valid credentials.
    if ( function_exists( 'wp_supports_ai' ) && wp_supports_ai() ) {
        return true;
    }
    // Fallback for builds without wp_supports_ai(): the prompt entry
    // point itself being present is a reasonable proxy.
    return function_exists( 'wp_ai_client_prompt' );
}

/**
 * AJAX: Generate all cards from a single prompt using the AI connector.
 */
add_action( 'wp_ajax_slidecrafterreborn_generate_cards_ai', function () {
    check_ajax_referer( 'slidecrafterreborn_save_slide', 'security' );

    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_send_json_error( [ 'message' => __( 'Permission denied.', 'slide-crafter-reborn' ) ] );
    }

    if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
        wp_send_json_error( [
            'message' => __( 'No AI connector is configured. Please set one up in Settings → Connectors.', 'slide-crafter-reborn' ),
            'code'    => 'no_connector',
        ] );
    }

    $prompt     = isset( $_POST['prompt'] )     ? sanitize_textarea_field( wp_unslash( $_POST['prompt'] ) )     : '';
    $card_count = isset( $_POST['card_count'] ) ? max( 1, min( absint( wp_unslash( $_POST['card_count'] ) ), 10 ) ) : 3;

    if ( empty( $prompt ) ) {
        wp_send_json_error( [ 'message' => __( 'Please describe what you want in your slider.', 'slide-crafter-reborn' ) ] );
    }

    // Each generation is a paid call to the AI provider: cap how often one account can ask.
    $limit_key = 'slidecrafterreborn_ai_rl_' . get_current_user_id();
    $used      = (int) get_transient( $limit_key );
    if ( $used >= 20 ) {
        wp_send_json_error( [ 'message' => __( 'Too many requests. Try again in a few minutes.', 'slide-crafter-reborn' ) ] );
    }
    set_transient( $limit_key, $used + 1, 10 * MINUTE_IN_SECONDS );
    $prompt = function_exists( 'mb_substr' ) ? mb_substr( $prompt, 0, 1000 ) : substr( $prompt, 0, 1000 );

    $full_prompt = "You are an HTML card generator for a WordPress slider plugin.
Create exactly {$card_count} slider cards about: {$prompt}
Write all visible text in this language: " . get_locale() . ".

Return ONLY a valid JSON array of strings, no markdown, no explanation, no backticks, no surrounding text.
Each element of the array is a self-contained HTML string for one slider card.
Rules for each card:
- A single <div> with inline styles only (no classes, no external CSS).
- Include an optional image (use https://picsum.photos/seed/UNIQUE/400/250 with a unique seed per card), a title in <h3>, a short text in <p>, and an optional <a> button styled inline.
- Keep each card compact and visually consistent with the others.

Respond with the JSON array only.";

    $raw = wp_ai_client_prompt( $full_prompt )->generate_text();

    if ( is_wp_error( $raw ) ) {
        $error_code = $raw->get_error_code();
        // Only treat this as a "no connector" situation if the error
        // genuinely indicates a missing/unconfigured provider.
        if ( in_array( $error_code, [ 'no_provider', 'provider_not_configured', 'unsupported' ], true ) ) {
            wp_send_json_error( [
                'message' => __( 'No AI connector is configured or ready. Please go to Settings → Connectors.', 'slide-crafter-reborn' ),
                'code'    => 'no_connector',
            ] );
        }
        wp_send_json_error( [
            'message' => sprintf(
                /* translators: %s: error message returned by the AI provider */
                __( 'AI request failed: %s', 'slide-crafter-reborn' ),
                $raw->get_error_message()
            ),
            'debug'   => $error_code,
        ] );
    }

    // Strip potential markdown fences just in case
    $raw = preg_replace( '/^```(?:json)?\s*/i', '', trim( $raw ) );
    $raw = preg_replace( '/\s*```$/', '', $raw );

    $cards = json_decode( $raw, true );

    if ( ! is_array( $cards ) || empty( $cards ) ) {
        wp_send_json_error( [
            'message' => __( 'The AI returned an unexpected response. Please try again.', 'slide-crafter-reborn' ),
            'raw'     => substr( $raw, 0, 300 ),
        ] );
    }

    // Sanitize each card with the same pipeline as manual cards.
    $cards = array_values( array_filter( array_map( function ( $card ) {
        return slidecrafterreborn_sanitize_card_html( is_scalar( $card ) ? (string) $card : '' );
    }, array_slice( $cards, 0, 10 ) ) ) );

    wp_send_json_success( [ 'cards' => $cards ] );
} );
