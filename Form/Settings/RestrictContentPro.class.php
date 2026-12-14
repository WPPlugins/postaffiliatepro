<?php
if (!defined('ABSPATH')) exit;

class postaffiliatepro_Form_Settings_RestrictContentPro extends postaffiliatepro_Form_Base {
    const RESTRICTCP_COMMISSION_ENABLED = 'rcppap-commission-enabled';
    const RESTRICTCP_CONFIG_PAGE = 'rcppap-config-page';
    const RESTRICTCP_REGISTRATION = 'rcppap-track-registration';
    const RESTRICTCP_REGISTRATION_ACTION_NAME = 'rcppap-registration-action-name';
    const RESTRICTCP_PAYMENTS = 'rcppap-track-payments';
    const RESTRICTCP_UPDATE_COMM_STATUS = 'rcppap-update-comm-status';

    public function __construct() {
        parent::__construct(self::RESTRICTCP_CONFIG_PAGE, 'options.php');
    }

    public function initSettings() {
        register_setting(postaffiliatepro::INTEGRATIONS_SETTINGS_PAGE_NAME, self::RESTRICTCP_COMMISSION_ENABLED, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
        register_setting(self::RESTRICTCP_CONFIG_PAGE, self::RESTRICTCP_REGISTRATION, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
        register_setting(self::RESTRICTCP_CONFIG_PAGE, self::RESTRICTCP_REGISTRATION_ACTION_NAME, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::RESTRICTCP_CONFIG_PAGE, self::RESTRICTCP_PAYMENTS, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
        register_setting(self::RESTRICTCP_CONFIG_PAGE, self::RESTRICTCP_UPDATE_COMM_STATUS, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
    }

    public function addPrimaryConfigMenu() {
        if (get_option(postaffiliatepro_Form_Settings_RestrictContentPro::RESTRICTCP_COMMISSION_ENABLED) === 'true') {
            add_submenu_page(
                'integrations-config-page-handle',
                'Restrict Content Pro',
                'Restrict Content Pro',
                'manage_options',
                'rcppapintegration-settings-page',
                array($this, 'printConfigPage')
                );
        }
    }

    public function printConfigPage() {
        $this->render();
    }

    protected function getTemplateFile() {
        return WP_PLUGIN_DIR . '/postaffiliatepro/Template/RestrictContentProConfig.xtpl';
    }

    protected function initForm() {
        $this->addCheckbox(self::RESTRICTCP_REGISTRATION);
        $this->addTextBox(self::RESTRICTCP_REGISTRATION_ACTION_NAME);
        $this->addCheckbox(self::RESTRICTCP_PAYMENTS);
        $this->addCheckbox(self::RESTRICTCP_UPDATE_COMM_STATUS);

        $this->addSubmit();
    }

    public function customFieldsToRestrictSignupForm() {
        postaffiliatepro::addHiddenFieldToPaymentForm();
    }
    
    public function updateStatus($newStatus, $paymentId) {
        if (get_option(self::RESTRICTCP_UPDATE_COMM_STATUS) !== 'true') {
            return false;
        }
        
        $this->_log('Received status: ' . $newStatus);
        
        switch ($newStatus) {
            case 'complete':
                $status = 'A';
                break;
            case 'pending':
                $status = 'P';
                break;
            case 'failed':
                $status = 'D';
                break;
            case 'refunded':
                return $this->refundTransaction($paymentId);
            default:
                $status = '';
        }
        
        if ($status == '') {
            $this->_log('Unsupported status ' . $newStatus);
            return false;
        }
        
        return $this->changeOrderStatus($paymentId, $status);
    }

    private function refundTransaction($orderId) {
        $limit = 100;
        $session = $this->getApiSession();
        if ($session === null || $session === '0') {
            $this->_log('We have no session to PAP installation! Transaction status change failed.');
            return;
        }
        $ids = $this->getTransactionIDsByOrderID($orderId, $session, 'A,P', $limit);
        if (empty($ids)) {
            $this->_log('Nothing to change, the commission does not exist in PAP.');
            return true;
        }

        $request = new Gpf_Rpc_FormRequest('Pap_Merchants_Transaction_TransactionsForm', 'makeRefundChargeback', $session);
        $request->addParam('ids', new Gpf_Rpc_Array($ids));
        $request->addParam('status', 'R');
        $request->addParam('merchant_note', 'Refunded automatically from WP RestrictContentPro');
        try {
            $request->sendNow();
        } catch (Exception $e) {
            $this->_log('A problem occurred while transaction status change with API: ' . $e->getMessage());
            return false;
        }

        return true;
    }
    
    public function trackRcpRegistration($POST, $userId, $price, $paymentId, $customer, $membershipId, $previousMembership, $registrationType) {
        if (get_option(self::RESTRICTCP_REGISTRATION) !== 'true') {
            return;
        }
        
        $action = '';
        if (get_option(self::RESTRICTCP_REGISTRATION_ACTION_NAME) != '') {
            $action = get_option(self::RESTRICTCP_REGISTRATION_ACTION_NAME);
        }      
        
        $wpuser = new WP_User($userId);

        $query = 'TotalCost='.$price.'&OrderID='.$membershipId.'&Data1='.$wpuser->user_email;

        try {
            $reg = rcp_get_registration();
            $lvlId = $reg->get_membership_level_id();
            $membershipLevel = rcp_get_membership_level($lvlId);

            $query .= '&ProductID='.urlencode($membershipLevel->get_name());
        } catch (Exception $e) {
            $this->_log('Error loading membership level: ' . $e->getMessage());
        }

        if ($action != '') {
            $query .= '&ActionCode='.$action;
        }

        if (isset($_REQUEST['pap_custom']) && (sanitize_text_field(wp_unslash($_REQUEST['pap_custom'])) != '')) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $query .= '&AccountId='.substr(sanitize_text_field(wp_unslash($_REQUEST['pap_custom'])),0,8); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $query .= '&visitorId='.substr(sanitize_text_field(wp_unslash($_REQUEST['pap_custom'])),-32); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
        }

        postaffiliatepro::sendRequest(postaffiliatepro::parseSaleScriptPath(), $query);
    }

    public function trackRcpPayment($paymentId, $params) {
        if (get_option(self::RESTRICTCP_UPDATE_COMM_STATUS) !== 'true') {
            return;
        }
		$this->_log('RCP payment details received: '.print_r($params, true)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r -- written only when the Debugging setting is enabled
		
		$level = rcp_get_membership_level($params['object_id']);
		$wpuser = new WP_User($params['user_id']);

        $query = 'TotalCost='.$params['amount'].'&OrderID='.$params['membership_id'];
        $query .= '&ProductID='.urlencode($level->get_name());
        $query .= '&Data1='.$wpuser->user_email;

        if (isset($_REQUEST['pap_custom']) && sanitize_text_field(wp_unslash($_REQUEST['pap_custom'])) != '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $query .= '&AccountId='.substr(sanitize_text_field(wp_unslash($_REQUEST['pap_custom'])),0,8); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $query .= '&visitorId='.substr(sanitize_text_field(wp_unslash($_REQUEST['pap_custom'])),-32); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
        }

        postaffiliatepro::sendRequest(postaffiliatepro::parseSaleScriptPath(), $query);
    }
}

$postaffiliatepro_SubmenuPriority = 35;
$postaffiliatepro_IntegrationRestrictContentPro = new postaffiliatepro_Form_Settings_RestrictContentPro();
add_action('admin_init', array($postaffiliatepro_IntegrationRestrictContentPro, 'initSettings'), 99);
add_action('admin_menu', array($postaffiliatepro_IntegrationRestrictContentPro, 'addPrimaryConfigMenu'), $postaffiliatepro_SubmenuPriority);

add_action('rcp_create_payment', array($postaffiliatepro_IntegrationRestrictContentPro, 'trackRcpPayment'), 99, 2);
add_action('rcp_form_processing', array($postaffiliatepro_IntegrationRestrictContentPro, 'trackRcpRegistration'), 99, 8);
add_action('rcp_update_payment_status', array($postaffiliatepro_IntegrationRestrictContentPro, 'updateStatus'), 99, 2);
add_action('rcp_before_register_form_fields', array($postaffiliatepro_IntegrationRestrictContentPro, 'customFieldsToRestrictSignupForm'));