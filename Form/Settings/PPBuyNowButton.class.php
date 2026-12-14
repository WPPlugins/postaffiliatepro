<?php
if (!defined('ABSPATH')) exit;

class postaffiliatepro_Form_Settings_PPBuyNowButton extends postaffiliatepro_Form_Base {
    const WPECPP_COMMISSION_ENABLED = 'wpecpp-commission-enabled';
    const WPECPP_CONFIG_PAGE = 'wpecpp-config-page';

    public function __construct() {
        parent::__construct(self::WPECPP_CONFIG_PAGE, 'options.php');
    }

    public function initSettings() {
        register_setting(postaffiliatepro::INTEGRATIONS_SETTINGS_PAGE_NAME, self::WPECPP_COMMISSION_ENABLED, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
    }

    protected function initForm() {
    }

    protected function getTemplateFile() {
        return WP_PLUGIN_DIR . '/postaffiliatepro/Template/PPBuyNowButtonConfig.xtpl';
    }

    public function addPrimaryConfigMenu() {
        if (get_option(self::WPECPP_COMMISSION_ENABLED) === 'true') {
            add_submenu_page('integrations-config-page-handle', 'PayPal Buy Now Button', 'PayPal Buy Now Button', 'manage_options', 'wpecppintegration-settings-page', array(
                    $this,
                    'printConfigPage'
            ));
        }
    }

    public function printConfigPage() {
        $this->render();
    }

    public function integratePayPalButton($output, $shortcode, $attr){
        if('wpecpp' !== $shortcode){
            return $output;
        }
        if (get_option(self::WPECPP_COMMISSION_ENABLED) !== 'true') {
            return $output;
        }
        $url = postaffiliatepro::parseServerPathForClickTrackingCode();
        $integration = '<input id="pap_dx8vc2s5" type="hidden" name="custom" value="">';
        $integration .= "<input type='hidden' name='notify_url' value='" . esc_url("http://{$url}plugins/PayPal/paypal.php") . "'>";

        $async = '';
        if (get_option(postaffiliatepro::ASYNC_ENABLED) == 'true') {
            $async = ' async';
        }

        // the PAP script has to sit inside this PayPal form (it fills the form's custom field), so it cannot be enqueued
        // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript
        $integration .= "<script$async id='pap_x2s6df8d' src='" . esc_url("//{$url}scripts/notifysale.php") . "' type='text/javascript'></script>";
        $output = substr_replace($output, $integration, strpos($output, '</form>'), 0);
        return $output;
    }
}
$postaffiliatepro_SubmenuPriority = 30;
$postaffiliatepro_IntegrationPPBuyNowButton = new postaffiliatepro_Form_Settings_PPBuyNowButton();
add_action('admin_init', array(
    $postaffiliatepro_IntegrationPPBuyNowButton,
    'initSettings'
), 99);
add_action('admin_menu', array(
    $postaffiliatepro_IntegrationPPBuyNowButton,
    'addPrimaryConfigMenu'
), $postaffiliatepro_SubmenuPriority);
add_filter( 'do_shortcode_tag', array(
    $postaffiliatepro_IntegrationPPBuyNowButton,
    'integratePayPalButton'
),10,3);