<?php
if (!defined('ABSPATH')) exit;

class postaffiliatepro_Form_Settings_SimplePayPro extends postaffiliatepro_Form_Base {
    const SIMPLEPAYPRO_COMMISSION_ENABLED = 'simplepaypro-commission-enabled';
    const SIMPLEPAYPRO_CONFIG_PAGE = 'simplepaypro-config-page';
    const SIMPLEPAYPRO_CAMPAIGN = 'simplepaypro-campaign';
    const SIMPLEPAYPRO_TRACK_RECURRING = 'simplepaypro-track-recurring';
    const SIMPLEPAYPRO_DATA1 = 'simplepaypro-data1';
    const SIMPLEPAYPRO_DATA2 = 'simplepaypro-data2';
    const SIMPLEPAYPRO_DATA3 = 'simplepaypro-data3';
    const SIMPLEPAYPRO_DATA4 = 'simplepaypro-data4';
    const SIMPLEPAYPRO_DATA5 = 'simplepaypro-data5';

    public function __construct() {
        parent::__construct(self::SIMPLEPAYPRO_CONFIG_PAGE, 'options.php');
    }

    protected function getTemplateFile() {
        return WP_PLUGIN_DIR . '/postaffiliatepro/Template/SimplePayProConfig.xtpl';
    }

    protected function initForm() {
        $campaignHelper = new postaffiliatepro_Util_CampaignHelper();
        $campaignList = $campaignHelper->getCampaignsList();

        $campaigns = array('0' => ' ');
        foreach ($campaignList as $row) {
            $campaigns[$row->get('campaignid')] = htmlspecialchars($row->get('name'));
        }
        $this->addSelect(self::SIMPLEPAYPRO_CAMPAIGN, $campaigns);

        $this->addCheckbox(self::SIMPLEPAYPRO_TRACK_RECURRING, null, 'onchange="hideConfigTable2()"');
        $productOptions = array(
                '0' => ' ',
                'id' => __('customer ID','postaffiliatepro'),
                'email' => __('customer email','postaffiliatepro'),
                'name' => __('customer name','postaffiliatepro')
        );
        $this->addSelect(self::SIMPLEPAYPRO_DATA1, $productOptions);
        $this->addSelect(self::SIMPLEPAYPRO_DATA2, $productOptions);
        $this->addSelect(self::SIMPLEPAYPRO_DATA3, $productOptions);
        $this->addSelect(self::SIMPLEPAYPRO_DATA4, $productOptions);
        $this->addSelect(self::SIMPLEPAYPRO_DATA5, $productOptions);

        $this->addSubmit();

        $code = '<script type="text/javascript">
                const isRecurringEnabled = "' . get_option(self::SIMPLEPAYPRO_TRACK_RECURRING) . '";
                if (isRecurringEnabled === "true") {
                    document.getElementById(\'form-table2\').style.display = "none";
                }
                
                function hideConfigTable2() {
                    if (document.getElementById(\''.self::SIMPLEPAYPRO_TRACK_RECURRING.'_\').checked == false) {
                        document.getElementById(\'form-table2\').style.display = "";
                    } else {
                        document.getElementById(\'form-table2\').style.display = "none";
                    }
                }
                </script>';
        $this->addHtml('hider', $code);
        $this->addHtml('papURL', esc_url(get_option(postaffiliatepro::PAP_URL_SETTING_NAME).'plugins/Stripe/stripe.php'.((get_option(postaffiliatepro::CLICK_TRACKING_ACCOUNT_SETTING_NAME) != '')?'?AccountId='.get_option(postaffiliatepro::CLICK_TRACKING_ACCOUNT_SETTING_NAME):'')));
    }

    public function initSettings() {
        register_setting(postaffiliatepro::INTEGRATIONS_SETTINGS_PAGE_NAME, self::SIMPLEPAYPRO_COMMISSION_ENABLED, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
           register_setting(self::SIMPLEPAYPRO_CONFIG_PAGE, self::SIMPLEPAYPRO_CAMPAIGN, ['sanitize_callback' => 'sanitize_text_field']);
           register_setting(self::SIMPLEPAYPRO_CONFIG_PAGE, self::SIMPLEPAYPRO_DATA1, ['sanitize_callback' => 'sanitize_text_field']);
           register_setting(self::SIMPLEPAYPRO_CONFIG_PAGE, self::SIMPLEPAYPRO_DATA2, ['sanitize_callback' => 'sanitize_text_field']);
           register_setting(self::SIMPLEPAYPRO_CONFIG_PAGE, self::SIMPLEPAYPRO_DATA3, ['sanitize_callback' => 'sanitize_text_field']);
           register_setting(self::SIMPLEPAYPRO_CONFIG_PAGE, self::SIMPLEPAYPRO_DATA4, ['sanitize_callback' => 'sanitize_text_field']);
           register_setting(self::SIMPLEPAYPRO_CONFIG_PAGE, self::SIMPLEPAYPRO_DATA5, ['sanitize_callback' => 'sanitize_text_field']);
           register_setting(self::SIMPLEPAYPRO_CONFIG_PAGE, self::SIMPLEPAYPRO_TRACK_RECURRING, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
    }

    public function addPrimaryConfigMenu() {
        if (get_option(self::SIMPLEPAYPRO_COMMISSION_ENABLED) === 'true') {
            add_submenu_page(
                'integrations-config-page-handle',
                'Simple Pay Pro',
                'Simple Pay Pro',
                'manage_options',
                'simplepayprointegration-settings-page',
                array($this, 'printConfigPage')
            );
        }
    }

    public function printConfigPage() {
        $this->render();
    }

    public function addHiddenCodeToForm($formId, $form) {
        // Adding hidden code to form so we could work with cookie in Stripe Customer object later
        if (get_option(self::SIMPLEPAYPRO_TRACK_RECURRING) === 'true') {
            postaffiliatepro::addHiddenFieldToPaymentForm();
        }
    }

    public function modifyCustomerInfo($customer_args) {
        if (get_option(self::SIMPLEPAYPRO_TRACK_RECURRING) == 'true' && !empty(sanitize_text_field(wp_unslash($_POST['form_values']['pap_custom'])))) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $papCookie = sanitize_text_field(wp_unslash($_POST['form_values']['pap_custom'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            if (isset($customer_args['description'])) {
                $customer_args['description'] = $customer_args['description'] . '||' . $papCookie;
            } else {
                $customer_args['description'] = $papCookie;
            }
        }
        return $customer_args;
    }

    public function confirmationMessage($paymentData) {
        if (get_option(self::SIMPLEPAYPRO_COMMISSION_ENABLED) !== 'true') {
            echo "<!-- Post Affiliate Pro sale tracking error - tracking not enabled -->\n";
            return;
        }
        $HTMLcontent = '';
        if (get_option(self::SIMPLEPAYPRO_TRACK_RECURRING) !== 'true') {
            $HTMLcontent .= "<!-- Post Affiliate Pro sale tracking -->\n";
            $contentToAsync = 'PostAffTracker.setAccountId(' . self::toJsString(postaffiliatepro::getAccountName()) . ');';
            $contentToAsync .= "var sale = PostAffTracker.createSale();\n";
            $contentToAsync .= 'sale.setTotalCost(' . self::toJsString($paymentData['paymentintents'][0]->amount_received / 100) . ");\n";
            $contentToAsync .= 'sale.setOrderID(' . self::toJsString($paymentData['paymentintents'][0]->id) . ");\n";
            $contentToAsync .= 'sale.setProductID(' . self::toJsString($paymentData['form']->id) . ");\n";
            for ($d = 1; $d <= 5; $d++) {
                $contentToAsync .= "sale.setData$d(" . self::toJsString($this->getTrackingData($paymentData['customer'], $d)) . ");\n";
            }

            if (get_option(self::SIMPLEPAYPRO_CAMPAIGN) != '') {
                $contentToAsync .= 'sale.setCampaignID(' . self::toJsString(get_option(self::SIMPLEPAYPRO_CAMPAIGN)) . ");\n";
            }

            if (isset($paymentData['customer']->discount->coupon->id)) {
                $contentToAsync .= 'sale.setCoupon(' . self::toJsString($paymentData['customer']->discount->coupon->id) . ");\n";
            }

            $currency = $paymentData['form']->currency;
            if (isset($paymentData['paymentintents'][0]->currency)) {
                $currency = strtoupper($paymentData['paymentintents'][0]->currency);
            }
            $contentToAsync .= 'sale.setCurrency(' . self::toJsString($currency) . ");\n";

            $contentToAsync .= 'PostAffTracker.register();';
            
            if (get_option(postaffiliatepro::ASYNC_ENABLED) !== 'true') {
                $HTMLcontent .= postaffiliatepro::getPAPTrackJSDynamicCode().'<script type="text/javascript">';
                $HTMLcontent .= $contentToAsync . "</script>\n";
            } else {
                $HTMLcontent .= postaffiliatepro::getPAPTrackJSAsyncCode($contentToAsync);
            }
        }

        echo $HTMLcontent; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tracking code built from JSON-encoded values
    }

    private function getTrackingData($customer, $n) {
        $data = get_option(constant('self::SIMPLEPAYPRO_DATA'.$n));
        switch ($data) {
            case 'id':
                if ($customer->id != '') {
                    return $customer->id;
                }
                return crc32($customer->email);
            case 'email':
            case 'name':
                return $customer->{$data};
            default: return '';
        }
    }
}

$postaffiliatepro_SubmenuPriority = 43;
$postaffiliatepro_IntegrationSimplePayPro = new postaffiliatepro_Form_Settings_SimplePayPro();
add_action('admin_init', array(
    $postaffiliatepro_IntegrationSimplePayPro,
    'initSettings'
), 99);
add_action('admin_menu', array(
    $postaffiliatepro_IntegrationSimplePayPro,
    'addPrimaryConfigMenu'
), $postaffiliatepro_SubmenuPriority);
add_filter('simpay_payment_receipt_viewed', array(
    $postaffiliatepro_IntegrationSimplePayPro,
    'confirmationMessage'
), 99);
add_action('simpay_form_before_form_bottom', array(
    $postaffiliatepro_IntegrationSimplePayPro,
    'addHiddenCodeToForm'
), 99, 2);
add_filter('simpay_create_customer_args', array(
    $postaffiliatepro_IntegrationSimplePayPro,
    'modifyCustomerInfo'
), 99);