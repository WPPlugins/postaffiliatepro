<?php
if (!defined('ABSPATH')) exit;

class postaffiliatepro_Util_ContactForm7Helper extends postaffiliatepro_Base {

    public static function formsExists() {
        global $wpdb;

        try {
            // Contact Form 7 stores its forms as posts; read-only count used for the admin menu
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $row = $wpdb->get_results($wpdb->prepare("SELECT count(*) AS count FROM %i WHERE %i = %s", [$wpdb->posts, 'post_type', 'wpcf7_contact_form']));
        } catch (Exception $e) {
            return 0;
        }
        if (!array_key_exists(0, $row))  {
            return 0;
        }
        return $row[0]->count;
    }

    public static function getFormList() {
        global $wpdb;

        // read-only list of Contact Form 7 forms for the settings page select
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        return $wpdb->get_results($wpdb->prepare("SELECT ID as cf7_unit_id, post_title as title FROM %i WHERE %i = %s", [$wpdb->posts, 'post_type', 'wpcf7_contact_form']));
    }
}
