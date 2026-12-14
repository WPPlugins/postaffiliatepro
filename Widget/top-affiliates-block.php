<?php
defined('ABSPATH') || exit;

function postaffiliatepro_register_top_affiliates_block(): void {
    $base_url = plugins_url('/', __FILE__);
    $version  = '1.0.0';

    // Editor script – loaded only in the block editor (admin).
    wp_register_script(
        'postaffiliatepro-top-affiliates-editor',
        $base_url . 'src/index.js',
        array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-element' ),
        $version,
        true  // load in footer
    );

    // Editor-only styles.
    wp_register_style(
        'postaffiliatepro-top-affiliates-editor-style',
        $base_url . 'src/editor.css',
        array(),
        $version
    );

    // Frontend + editor styles.
    wp_register_style(
        'postaffiliatepro-top-affiliates-style',
        $base_url . 'src/style.css',
        array(),
        $version
    );

    register_block_type(__DIR__);
}
add_action('init', 'postaffiliatepro_register_top_affiliates_block');

function postaffiliatepro_flush_top_affiliates_cache(int $post_id): void {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }

    global $wpdb;
    // bulk delete of this block's transients by prefix - there is no WordPress API for it
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            '_transient_pap_top_affiliates_%'
        )
    );
}
add_action('save_post', 'postaffiliatepro_flush_top_affiliates_cache');