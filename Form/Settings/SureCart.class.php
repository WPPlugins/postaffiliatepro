<?php
if (!defined('ABSPATH')) exit;

class postaffiliatepro_Form_Settings_SureCart extends postaffiliatepro_Form_Base {
    public const SURECART_COMMISSION_ENABLED = 'surecart-commission-enabled';
    private const SURECART_CONFIG_PAGE = 'surecart-config-page';
    private const SURECART_COUPONS_TRACKING = 'surecart-coupons-tracking';
    private const SURECART_PRODUCT_ID = 'surecart-product-id';
    private const SURECART_DATA1 = 'surecart-data1';
    private const SURECART_DATA2 = 'surecart-data2';
    private const SURECART_DATA3 = 'surecart-data3';
    private const SURECART_DATA4 = 'surecart-data4';
    private const SURECART_DATA5 = 'surecart-data5';
    private const SURECART_CAMPAIGN = 'surecart-campaign';

    public function __construct() {
        parent::__construct(self::SURECART_CONFIG_PAGE, 'options.php');
    }

    protected function getTemplateFile() {
        return WP_PLUGIN_DIR . '/postaffiliatepro/Template/SureCartConfig.xtpl';
    }

    protected function initForm() {
        $this->addCheckbox(self::SURECART_COUPONS_TRACKING);
        $this->addSelect(self::SURECART_PRODUCT_ID, array(
            '0' => ' ',
            'product_id' => __('product ID','postaffiliatepro'),
            'product_name' => __('product name','postaffiliatepro'),
            'product_sku' => __('product SKU','postaffiliatepro'),
            'product_slug' => __('product slug','postaffiliatepro')
        ));

        $dataOptions = array(
            '0' => ' ',
            'customer_id' => __('customer ID','postaffiliatepro'),
            'customer_email' => __('customer email','postaffiliatepro'),
            'customer_name' => __('customer name','postaffiliatepro'),
            'product_id' => __('product ID','postaffiliatepro'),
            'product_name' => __('product name','postaffiliatepro'),
            'product_sku' => __('product SKU','postaffiliatepro'),
            'product_slug' => __('product slug','postaffiliatepro')
        );
        $this->addSelect(self::SURECART_DATA1, $dataOptions);
        $this->addSelect(self::SURECART_DATA2, $dataOptions);
        $this->addSelect(self::SURECART_DATA3, $dataOptions);
        $this->addSelect(self::SURECART_DATA4, $dataOptions);
        $this->addSelect(self::SURECART_DATA5, $dataOptions);

        $campaignHelper = new postaffiliatepro_Util_CampaignHelper();
        $campaignList = $campaignHelper->getCampaignsList();

        $campaigns = array(
            '0' => ' '
        );
        foreach ($campaignList as $row) {
            $campaigns[$row->get('campaignid')] = htmlspecialchars($row->get('name'));
        }
        $this->addSelect(self::SURECART_CAMPAIGN, $campaigns);

        $this->addSubmit();
    }

    public function initSettings() {
        register_setting(postaffiliatepro::INTEGRATIONS_SETTINGS_PAGE_NAME, self::SURECART_COMMISSION_ENABLED, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
        register_setting(self::SURECART_CONFIG_PAGE, self::SURECART_COUPONS_TRACKING, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
        register_setting(self::SURECART_CONFIG_PAGE, self::SURECART_PRODUCT_ID, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::SURECART_CONFIG_PAGE, self::SURECART_DATA1, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::SURECART_CONFIG_PAGE, self::SURECART_DATA2, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::SURECART_CONFIG_PAGE, self::SURECART_DATA3, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::SURECART_CONFIG_PAGE, self::SURECART_DATA4, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::SURECART_CONFIG_PAGE, self::SURECART_DATA5, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::SURECART_CONFIG_PAGE, self::SURECART_CAMPAIGN, ['sanitize_callback' => 'sanitize_text_field']);
    }

    public function addPrimaryConfigMenu() {
        if (get_option(self::SURECART_COMMISSION_ENABLED) === 'true') {
            add_submenu_page('integrations-config-page-handle', 'SureCart', 'SureCart', 'manage_options', 'surecartintegration-settings-page', array(
                $this,
                'printConfigPage'
            ));
        }
    }

    public function printConfigPage() {
        $this->render();
    }

	public function addCssToHead() {
		if (get_option(self::SURECART_COMMISSION_ENABLED) === 'true') {
			echo "
<style>
    .paphideme {
        display: none;
    }
</style>
";
		}
	}

	public function integrateSureCartShortcodeForm($content) {
		if (get_option(self::SURECART_COMMISSION_ENABLED) !== 'true') {
			return $content;
		}
		$writeCookieCode = $this->getWriteCookieCode();
		return '<style>.paphideme {display: none;}</style>'.$content . $writeCookieCode;
	}

    public function writeCookieToHiddenField() {
	    if (is_feed()) {
		    return;
	    }
        if (get_option(self::SURECART_COMMISSION_ENABLED) !== 'true') {
			return;
        }
		echo $this->getWriteCookieCode(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static JS, the only dynamic string is JSON-encoded
    }

    public function trackInitialPurchase($purchase, $isRecurringFallback = false) {
        if (get_option(self::SURECART_COMMISSION_ENABLED) !== 'true') {
            return;
        }
        if (!class_exists('SureCart\Models\Purchase') || !($purchase instanceof \SureCart\Models\Purchase)) {
            postaffiliatepro_Base::_log('SureCart is not active or the tracking function received incorrect object. Tracking is stopped.');
            return;
        }
        $orderInstance = new \SureCart\Models\Order();
        $orderObject = $orderInstance::find($purchase->initial_order);
        $checkoutInstance = new \SureCart\Models\Checkout();
        $checkout = $checkoutInstance::find($orderObject->checkout);
        $cookie = trim($checkout->metadata->papvisitorid ?? '');
        $ip = $checkout->ip_address ?? '';
        $query = 'AccountId=' . postaffiliatepro::getAccountName() . '&visitorId=' . substr($cookie, -32);
        $campaignId = get_option(self::SURECART_CAMPAIGN);
        if ($campaignId && $campaignId !== '0') {
            $query .= '&CampaignID=' . $campaignId;
        }
        $totalCost = $checkout->net_paid_amount ?? 0;
		$totalCost /= 100;
        $productId = $this->getExtraData($purchase, 'productID');
        $coupon = '';
        if ($checkout->discount && get_option(self::SURECART_COUPONS_TRACKING) === 'true') {
            $discountInstance = new \SureCart\Models\Discount();
            $discount = $discountInstance::find($checkout->discount);
            $couponInstance = new \SureCart\Models\Promotion();
            $coupon = $couponInstance::find($discount->promotion)->code;
        }
        $orderId = $purchase->subscription ?? $purchase->id;
        if ($isRecurringFallback) {
            $orderId = $purchase->id;
        }
        $query .= "&TotalCost=$totalCost&OrderID=$orderId&ProductID=$productId";
        $query .= "&Currency=$checkout->currency&ip=$ip&Coupon=$coupon";
        for ($d = 1; $d <=5; $d++) {
            $query .= "&Data$d=" . urlencode($this->getExtraData($purchase, $d));
        }
        self::_log('Sending a tracking request with these details: ' . print_r($query, true)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r -- written only when the Debugging setting is enabled
        self::sendRequest(postaffiliatepro::parseSaleScriptPath(), $query);
    }

    public function trackSubscriptionRenewed($subscription) {
        if (get_option(self::SURECART_COMMISSION_ENABLED) !== 'true') {
            return;
        }
        if (!class_exists('SureCart\Models\Subscription') || !($subscription instanceof \SureCart\Models\Subscription)) {
            postaffiliatepro_Base::_log('SureCart is not active or the tracking function received incorrect object. Tracking is stopped.');
            return;
        }
        postaffiliatepro_Base::_log('Tracking renewal of subscription: ' . $subscription->id);
        $session = $this->getApiSession();
        if ($session === null || $session === '0') {
            $session = new Pap_Api_Session($this->getApiSessionUrl());
        }

        if (!$this->fireRecurringCommissions($session, $subscription->id, $subscription->subtotal_amount / 100, $subscription->currency)) {
            self::_log('Recurring commission for order ID ' . $subscription->id . ' failed, trying to create a regular commission.');
            $purchase = new \SureCart\Models\Purchase();
            $purchase = $purchase::find($subscription->purchase);
            $this->trackInitialPurchase($purchase, true);
        }
    }

    private function getExtraData($purchase, $field) {
        if ($field === 'productID') {
            $data = get_option(self::SURECART_PRODUCT_ID);
        } else {
            $data = get_option(constant('self::SURECART_DATA'.$field));
        }
        if ($data === '0') {
            return '';
        }
        $dataArray = explode('_', $data);
        if ($dataArray[0] === 'customer') {
            $customerInstance = new \SureCart\Models\Customer();
            return urlencode($customerInstance::find($purchase->customer)->{$dataArray[1]});
        }
        $productInstance = new \SureCart\Models\Product();
        return urlencode($productInstance::find($purchase->product)->{$dataArray[1]});
    }

	private function getWriteCookieCode() {
		return '<script type="text/javascript">
	window.papSureCartTrackingIdAdded = false;
    try {
        let papsurecartinput = document.querySelectorAll("sc-input[name=\'papvisitorid\']");
        if (papsurecartinput.length) {
            let papInterval = setInterval(function() {
				if (!window.papSureCartTrackingIdAdded && papsurecartinput[0].shadowRoot && papsurecartinput[0].shadowRoot.querySelectorAll(\'input[name="papvisitorid"]\').length) {
					if (typeof PostAffTracker !== "undefined") {
			            papsurecartinput[0].shadowRoot.querySelectorAll(\'input[name="papvisitorid"]\')[0].value = PostAffTracker.getVisitorId();
			        } else {
			            papsurecartinput[0].shadowRoot.querySelectorAll(\'input[name="papvisitorid"]\')[0].value = window.localStorage.getItem("PAPVisitorId") || (document.cookie.match(/PAPVisitorId=([^;]+)/) ? document.cookie.match(/PAPVisitorId=([^;]+)/)[1] : "");
			        }
                    window.papSureCartTrackingIdAdded = true;
					clearInterval(papInterval);
				}
			}, 500);
        }
    } catch (e) {
    	console.error('.self::toJsString(__('Error while trying to write PAP visitor ID to SureCart input field','postaffiliatepro').': ').' + e);
    }
</script>';
	}
}

$postaffiliatepro_SubmenuPriority = 48;
$postaffiliatepro_IntegrationSureCart = new postaffiliatepro_Form_Settings_SureCart();
add_action('admin_init', array(
    $postaffiliatepro_IntegrationSureCart,
    'initSettings'
), 99);
add_action('admin_menu', array(
    $postaffiliatepro_IntegrationSureCart,
    'addPrimaryConfigMenu'
), $postaffiliatepro_SubmenuPriority);

add_action('wp_head', array(
    $postaffiliatepro_IntegrationSureCart,
	'addCssToHead'
), 99);

add_filter('surecart/shortcode/render', array(
    $postaffiliatepro_IntegrationSureCart,
	'integrateSureCartShortcodeForm'
), 100);

add_action('wp_footer', array(
    $postaffiliatepro_IntegrationSureCart,
    'writeCookieToHiddenField'
), 100);

add_action('surecart/purchase_created', array(
    $postaffiliatepro_IntegrationSureCart,
    'trackInitialPurchase'
));
add_action('surecart/subscription_renewed', array(
    $postaffiliatepro_IntegrationSureCart,
    'trackSubscriptionRenewed'
));