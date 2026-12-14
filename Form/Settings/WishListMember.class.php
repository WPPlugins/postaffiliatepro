<?php
if (!defined('ABSPATH')) exit;

class postaffiliatepro_Form_Settings_WishListMember extends postaffiliatepro_Form_Base {
    const WLM_COMMISSION_ENABLED = 'wlm-commission-enabled';
    const WLM_CONFIG_PAGE = 'wlm-config-page';
    const WLM_TRACK_RECURRING = 'wlm-track-recurring';
    const WLM_TRACK_REGISTRATION = 'wlm-track-registration';

    public function __construct() {
        parent::__construct(self::WLM_CONFIG_PAGE, 'options.php');
    }

    protected function getTemplateFile() {
        return WP_PLUGIN_DIR . '/postaffiliatepro/Template/WLMConfig.xtpl';
    }

    protected function initForm() {
        $this->addTextBox(self::WLM_TRACK_REGISTRATION, 30);
        $this->addCheckbox(self::WLM_TRACK_RECURRING);

        $this->addSubmit();
    }

    public function initSettings() {
        register_setting(postaffiliatepro::INTEGRATIONS_SETTINGS_PAGE_NAME, self::WLM_COMMISSION_ENABLED, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
        register_setting(self::WLM_CONFIG_PAGE, self::WLM_TRACK_REGISTRATION, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::WLM_CONFIG_PAGE, self::WLM_TRACK_RECURRING, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
    }

    public function addPrimaryConfigMenu() {
        if (get_option(self::WLM_COMMISSION_ENABLED) === 'true') {
            add_submenu_page(
                'integrations-config-page-handle',
                'WishList Member',
                'WishList Member',
                'manage_options',
                'wlm-settings-page',
                array($this, 'printConfigPage')
            );
        }
    }

    public function printConfigPage() {
        $this->render();
    }

    public function WLMnewUserRegistration($message, WishListMemberPluginMethods $functions) {
        if (get_option(self::WLM_COMMISSION_ENABLED) !== 'true' || !isset($_POST['wpm_id'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            return $message;
        }
        $levels = new WLMAPIMethods();
        $levels = $levels->get_level(sanitize_text_field(wp_unslash($_POST['wpm_id']))); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized

        if (isset($_POST['mergewith'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $members = wlmapi_get_level_member_data(sanitize_text_field(wp_unslash($_POST['wpm_id'])),sanitize_text_field(wp_unslash($_POST['mergewith']))); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
        }

        if (empty($members)) {
            $this->_log('WishListMember - $members not loaded, ending.');
            return $message;
        }

        $email = '';
        if (isset($_POST['email'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $email = sanitize_email(wp_unslash($_POST['email'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
        }
        $message = str_replace('(wlmredirect,3000)', '(wlmredirect,5000)', $message);
        $message = str_replace('<meta http-equiv="refresh" content="3', '<meta http-equiv="refresh" content="5', $message);
        $message .= "<!-- Post Affiliate Pro sale tracking -->\n";
        $contentToAsync = 'PostAffTracker.setAccountId(' . self::toJsString(self::getAccountName()) . ");\n
            var sale = PostAffTracker.createSale();\n
            sale.setProductID(" . self::toJsString($levels['level']['name']) . ");\n
            sale.setOrderID(" . self::toJsString($members['member']['level']->TxnID) . ");\n
            sale.setData1(" . self::toJsString($email) . ");\n";

        if (get_option(self::WLM_TRACK_REGISTRATION) != ''
            && isset($_POST['firstname']) && isset($_POST['lastname'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- action code is set; request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $fullName = sanitize_text_field(wp_unslash($_POST['firstname'])) . ' ' . sanitize_text_field(wp_unslash($_POST['lastname'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $contentToAsync .= 'var action = PostAffTracker.createAction(' . self::toJsString(get_option(self::WLM_TRACK_REGISTRATION)) . ");\n
            action.setOrderID(" . self::toJsString($fullName) . ");\n
            action.setData1(" . self::toJsString($email) . ");\n";
        }
        $contentToAsync .= "PostAffTracker.register();\n";
        
        if (get_option(postaffiliatepro::ASYNC_ENABLED) != 'true') {
            $result = postaffiliatepro::getPAPTrackJSDynamicCode().'<script type="text/javascript">';
            $result .= $contentToAsync . "</script>\n";
        } else {
            $result = postaffiliatepro::getPAPTrackJSAsyncCode($contentToAsync);
        }

        return $message.$result."<!-- /Post Affiliate Pro sale tracking -->\n";
    }

    public function WLMRecurringCommission() {
        if (get_option(self::WLM_COMMISSION_ENABLED) !== 'true' || !isset($_POST['sctxnid'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            return;
        }
        $orderId = sanitize_text_field(wp_unslash($_POST['sctxnid'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized

        $session = $this->getApiSession();
        if ($session === null || $session === '0') {
            $this->_log('We have no session to PAP installation! Recurring commission failed.');
            return;
        }

        if ($orderId == '' || $orderId == null) {
            $this->_log('No order ID found! Recurring commission failed.');
            return;
        }
        $this->fireRecurringCommissions($session, $orderId);
    }
}

$postaffiliatepro_SubmenuPriority = 50;
$postaffiliatepro_IntegrationWishListMember = new postaffiliatepro_Form_Settings_WishListMember();
add_action('admin_init', array($postaffiliatepro_IntegrationWishListMember, 'initSettings'), 99);
add_action('admin_menu', array($postaffiliatepro_IntegrationWishListMember, 'addPrimaryConfigMenu'), $postaffiliatepro_SubmenuPriority);

add_filter('wishlistmember_after_registration_page', array($postaffiliatepro_IntegrationWishListMember, 'WLMnewUserRegistration'), 99, 2);
add_action('wlm_shoppingcart_rebill', array($postaffiliatepro_IntegrationWishListMember, 'WLMRecurringCommission'));