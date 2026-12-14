<?php
if (!defined('ABSPATH')) exit;

class postaffiliatepro_Form_Settings_S2Member extends postaffiliatepro_Form_Base {
    const S2MEMBER_COMMISSION_ENABLED = 's2member-commission-enabled';
    const S2MEMBER_CONFIG_PAGE = 's2member-config-page';
    const S2MEMBER_CAMPAIGN = 's2member-campaign';
    const S2MEMBER_TRACK_RECURRING = 's2member-track-recurring';

    public function __construct() {
        parent::__construct(self::S2MEMBER_CONFIG_PAGE, 'options.php');
    }

    public function initSettings() {
        register_setting(postaffiliatepro::INTEGRATIONS_SETTINGS_PAGE_NAME, self::S2MEMBER_COMMISSION_ENABLED, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
        register_setting(self::S2MEMBER_CONFIG_PAGE, self::S2MEMBER_CAMPAIGN, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::S2MEMBER_CONFIG_PAGE, self::S2MEMBER_TRACK_RECURRING, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
    }

    public function addPrimaryConfigMenu() {
        if (get_option(postaffiliatepro_Form_Settings_S2Member::S2MEMBER_COMMISSION_ENABLED) === 'true') {
            add_submenu_page(
                'integrations-config-page-handle',
                's2Member',
                's2Member',
                'manage_options',
                's2memberintegration-settings-page',
                array($this, 'printConfigPage')
                );
        }
    }

    public function printConfigPage() {
        $this->render();
    }

    protected function getTemplateFile() {
        return WP_PLUGIN_DIR . '/postaffiliatepro/Template/S2MemberConfig.xtpl';
    }

    protected function initForm() {
        $campaignHelper = new postaffiliatepro_Util_CampaignHelper();
        $campaignList = $campaignHelper->getCampaignsList();

        $campaigns = array('0' => ' ');
        foreach ($campaignList as $row) {
            $campaigns[$row->get('campaignid')] = htmlspecialchars($row->get('name'));
        }
        $this->addSelect(self::S2MEMBER_CAMPAIGN, $campaigns);
        $this->addCheckbox(self::S2MEMBER_TRACK_RECURRING);

        $this->addSubmit();
    }

    public function s2MemberPayPalButton($buttoncode, $params) {
        $buttoncode = str_replace('name="notify_url"', 'name="notify_url" id="pap_ab78y5t4a"', $buttoncode);
        
        $contentToAsync = 'PostAffTracker.setAccountId(' . postaffiliatepro_Base::toJsString(postaffiliatepro_Base::getAccountName()) . ');
                 PostAffTracker.writeCookieToCustomField(\'pap_ab78y5t4a\', \'\', \'pap_custom\');';
        
        if (get_option(postaffiliatepro::ASYNC_ENABLED) != 'true') {
            $result = postaffiliatepro::getPAPTrackJSDynamicCode().'<script type="text/javascript">';
            $result .= $contentToAsync . "</script>\n";
        } else {
            $result = postaffiliatepro::getPAPTrackJSAsyncCode($contentToAsync);
        }
        
        return $buttoncode.$result;
    }

    public function s2MemberRecurringTracking($params) {
        // payment notification handling...
        $paypal = map_deep(wp_unslash($_REQUEST), 'sanitize_text_field'); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
		$this->_log('Received notification from Paypal: '.print_r($paypal, true)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r -- written only when the Debugging setting is enabled
		
		if ($paypal['txn_type'] != 'subscr_payment') {
			$this->_log('Paypal transaction type: '.$paypal['txn_type']);
			return;
		}

        $papCookies = '';
        if (isset($_GET['pap_custom'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $papCookies = sanitize_text_field(wp_unslash($_GET['pap_custom'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
        }

        $query = 'AccountId='.substr($papCookies,0,8). '&visitorId='.substr($papCookies,-32);
        $query .= '&TotalCost='.urlencode($paypal['mc_gross']).'&OrderID='.urlencode($paypal['txn_id'].'(1)');
        $query .= '&ProductID='.urlencode($paypal['item_name']);
        $query .= '&Currency='.urlencode($paypal['mc_currency']);
        $query .= '&Data1='.urlencode($paypal['payer_email']);

        if (get_option(self::S2MEMBER_CAMPAIGN) !== '' &&
                get_option(self::S2MEMBER_CAMPAIGN) !== null &&
                get_option(self::S2MEMBER_CAMPAIGN) !== 0 &&
                get_option(self::S2MEMBER_CAMPAIGN) !== '0') {
            $query .= '&CampaignID='.get_option(self::S2MEMBER_CAMPAIGN);
        }

        postaffiliatepro::sendRequest(postaffiliatepro::parseSaleScriptPath(), $query);
    }
}

$postaffiliatepro_SubmenuPriority = 40;
$postaffiliatepro_IntegrationS2Member = new postaffiliatepro_Form_Settings_S2Member();
add_action('admin_init', array($postaffiliatepro_IntegrationS2Member, 'initSettings'), 99);
add_action('admin_menu', array($postaffiliatepro_IntegrationS2Member, 'addPrimaryConfigMenu'), $postaffiliatepro_SubmenuPriority);

add_filter('ws_plugin__s2member_sc_paypal_button', array($postaffiliatepro_IntegrationS2Member, 's2MemberPayPalButton'), 99, 2);
add_action('ws_plugin__s2member_before_paypal_notify', array($postaffiliatepro_IntegrationS2Member, 's2MemberRecurringTracking'));