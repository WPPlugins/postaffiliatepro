<?php
if (!defined('ABSPATH')) exit;

class postaffiliatepro_Form_Settings_StripePayments extends postaffiliatepro_Form_Base {
    const STRIPEPAYMENTS_COMMISSION_ENABLED = 'stripepay-commission-enabled';
    const STRIPEPAYMENTS_CONFIG_PAGE = 'stripepay-config-page';

    public function __construct() {
        parent::__construct(self::STRIPEPAYMENTS_CONFIG_PAGE, 'options.php');
    }

    public function initSettings() {
        register_setting(postaffiliatepro::INTEGRATIONS_SETTINGS_PAGE_NAME, self::STRIPEPAYMENTS_COMMISSION_ENABLED, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
    }

    protected function initForm() {
    }

    protected function getTemplateFile() {
        return WP_PLUGIN_DIR . '/postaffiliatepro/Template/StripePaymentsConfig.xtpl';
    }

    public function addPrimaryConfigMenu() {
        if (get_option(self::STRIPEPAYMENTS_COMMISSION_ENABLED) === 'true') {
            add_submenu_page('integrations-config-page-handle', 'Stripe Payments', 'Stripe Payments', 'manage_options', 'stripepayintegration-settings-page', array(
                $this,
                'printConfigPage'
            ));
        }
    }

    public function printConfigPage() {
        $this->render();
    }

    public function addCookieToStripeCustomer($customer_data) {
        $customer_data['description'] = (isset($_POST['papCookie'])) ? sanitize_text_field(wp_unslash($_POST['papCookie'])) : 'noCookieRecognized'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
        return $customer_data;
    }

    public function addHiddenCookieFieldToCheckout($output, $data) {
        $output .= '<input id="papCookieForStripePayments" type="hidden" name="papCookie" value="">';
        return $output;
    }

    public function handleFooterFunctions($content) {
        if (get_option(self::STRIPEPAYMENTS_COMMISSION_ENABLED) !== 'true') {
            return false;
        }
        if (is_feed()) {
            return false;
        }

        if (isset($_GET['pap']) && $_GET['pap'] === 'asp') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $contentToAsync = $this->handleThankYouPageCode();
        } else {
            $contentToAsync = $this->addWriteCookieToFieldToFooter();
        }

        if (get_option(postaffiliatepro::ASYNC_ENABLED) != 'true') {
            $content .= postaffiliatepro::getPAPTrackJSDynamicCode().'<script type="text/javascript">';
            $content .= $contentToAsync."</script>\n";
        } else {
            $content .= postaffiliatepro::getPAPTrackJSAsyncCode($contentToAsync);
        }

        // tracking code is built from JSON-encoded values; $content is passed through unchanged for other wp_footer callbacks
        echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    private function handleThankYouPageCode() {
        $sess    = ASP_Session::get_instance();
        $aspData = $sess->get_transient_data('asp_data');
        if ( empty( $aspData ) ) {
            $this->_log('No data');
            // no session data, let's display nothing for now
            return '';
        }

        $result = "var sale = PostAffTracker.createSale();\n";
        $result .= 'sale.setTotalCost(' . self::toJsString($aspData['paid_amount']) . ");\n";
        $result .= 'sale.setOrderID(' . self::toJsString($aspData['order_post_id']) . ");\n";
        $result .= 'sale.setCurrency(' . self::toJsString($aspData['currency_code']) . ");\n";
        $result .= 'sale.setProductID(' . self::toJsString($aspData['product_id']) . ");\n";
        $result .= 'sale.setData1(' . self::toJsString($aspData['stripeEmail']) . ");\n";
        $result .= 'PostAffTracker.register();';

        return $result;
    }

    private function addWriteCookieToFieldToFooter() {
        return 'PostAffTracker.writeCookieToCustomField("papCookieForStripePayments", "", "", false);';
    }

    public function addParamsToThankYouPage($data, $atts) {
        if (isset($data['thankyou_page_url']) && $data['thankyou_page_url'] !== '') {
            $thanks = base64_decode($data['thankyou_page_url']);
            if (strpos($thanks, '?') === false) {
                $thanks .= '?';
            } else {
                $thanks .= '&';
            }
            $thanks .= 'pap=asp';
            $data['thankyou_page_url'] = base64_encode($thanks);
        }
        return $data;
    }
}
$postaffiliatepro_SubmenuPriority = 47;
$postaffiliatepro_IntegrationStripePayments = new postaffiliatepro_Form_Settings_StripePayments();
add_action('admin_init', array(
    $postaffiliatepro_IntegrationStripePayments,
    'initSettings'
), 99);
add_action('admin_menu', array(
    $postaffiliatepro_IntegrationStripePayments,
    'addPrimaryConfigMenu'
), $postaffiliatepro_SubmenuPriority);

//asp_ng_before_customer_create_update

add_filter('asp_customer_data_before_create', array(
    $postaffiliatepro_IntegrationStripePayments,
    'addCookieToStripeCustomer'
), 99);
add_filter('asp_button_output_before_custom_field', array(
    $postaffiliatepro_IntegrationStripePayments,
    'addHiddenCookieFieldToCheckout'
), 99, 2);
add_filter('asp-button-output-data-ready', array(
    $postaffiliatepro_IntegrationStripePayments,
    'addParamsToThankYouPage'
), 99, 2);
add_filter('wp_footer', array(
    $postaffiliatepro_IntegrationStripePayments,
    'handleFooterFunctions'
), 100);