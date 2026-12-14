<?php
if (!defined('ABSPATH')) exit;

class postaffiliatepro_Form_Settings_WooComm extends postaffiliatepro_Form_Base {
    const WOOCOMM_COMMISSION_ENABLED = 'woocomm-commission-enabled';
    const WOOCOMM_CONFIG_PAGE = 'woocomm-config-page';
    const WOOCOMM_ORDERID_SETTING = 'woocomm-orderid';
    const WOOCOMM_PERPRODUCT = 'woocomm-per-product';
    const WOOCOMM_PRODUCT_ID = 'woocomm-product-id';
    const WOOCOMM_DATA1 = 'woocomm-data1';
    const WOOCOMM_DATA2 = 'woocomm-data2';
    const WOOCOMM_DATA3 = 'woocomm-data3';
    const WOOCOMM_DATA4 = 'woocomm-data4';
    const WOOCOMM_DATA5 = 'woocomm-data5';
    const WOOCOMM_CAMPAIGN = 'woocomm-campaign';
    const WOOCOMM_STATUS_UPDATE = 'woocomm-status-update';
    const WOOCOMM_AFFILIATE_APPROVAL = 'woocomm-affiliate-approval';
    // order meta: the affiliate approval was already handled for the order
    const WOOCOMM_AFFILIATE_APPROVAL_DONE = '_pap_affiliate_approval_done';
    const AFFILIATE_STATUS_PENDING = 'P';
    const AFFILIATE_STATUS_APPROVED = 'A';
    const WOOCOMM_TRACK_RECURRING_TOTAL = 'woocomm-track-recurring-total';
    const WOOCOMM_TRACK_RECURRING_SEPARATELY = 'woocomm-track-recurring-separately';
    const WOOCOMM_DEDUCT_FEES = 'woocomm-deduct-fees';
    
    const WOOCOMM_ORDER_ID = 'Order ID';
    const WOOCOMM_ORDER_NUMBER = 'Order number';

    private $saleTrackingCodeAdded = false;

    public function __construct() {
        parent::__construct(self::WOOCOMM_CONFIG_PAGE, 'options.php');
    }

    protected function getTemplateFile() {
        return WP_PLUGIN_DIR . '/postaffiliatepro/Template/WooCommConfig.xtpl';
    }

    protected function initForm() {
        $this->addSelect(self::WOOCOMM_ORDERID_SETTING, array(
                self::WOOCOMM_ORDER_ID => self::WOOCOMM_ORDER_ID,
                self::WOOCOMM_ORDER_NUMBER => self::WOOCOMM_ORDER_NUMBER
        ));
        $this->addCheckbox(self::WOOCOMM_PERPRODUCT);
        $this->addCheckbox(self::WOOCOMM_TRACK_RECURRING_TOTAL);
        $this->addCheckbox(self::WOOCOMM_TRACK_RECURRING_SEPARATELY);
        $this->addCheckbox(self::WOOCOMM_DEDUCT_FEES);
        $this->addSelect(self::WOOCOMM_PRODUCT_ID, array(
                '0' => ' ',
                'id' => 'product ID',
                'title' => 'product name',
                'var' => 'variation ID',
                'sku' => 'SKU',
                'categ' => 'product category',
                'tag' => 'product tag',
                'role' => 'user role'
        ));
        $this->addCheckbox(self::WOOCOMM_STATUS_UPDATE);

        $productOptions = array(
                '0' => ' ',
                'id' => 'customer ID',
                'email' => 'customer email',
                'name' => 'customer name', // $billing_first_name $billing_last_name
		        'phone' => 'customer phone',
                'pmethod' => 'payment method', // $payment_method_title
                'discount' => 'cart discount', // $cart_discount
                'coupon' => 'coupon code',
                'title' => 'product name',
                'order' => 'order name',
                'order_note' => 'order note'

        );
        $this->addSelect(self::WOOCOMM_DATA1, $productOptions);
        $this->addSelect(self::WOOCOMM_DATA2, $productOptions);
        $this->addSelect(self::WOOCOMM_DATA3, $productOptions);
        $this->addSelect(self::WOOCOMM_DATA4, $productOptions);
        $this->addSelect(self::WOOCOMM_DATA5, $productOptions);
        $this->addTextBox(self::WOOCOMM_AFFILIATE_APPROVAL);

        $campaignHelper = new postaffiliatepro_Util_CampaignHelper();
        $campaignList = $campaignHelper->getCampaignsList();

        $campaigns = array(
                '0' => ' '
        );
        foreach ($campaignList as $row) {
            $campaigns[$row->get('campaignid')] = htmlspecialchars($row->get('name'));
        }
        $this->addSelect(self::WOOCOMM_CAMPAIGN, $campaigns);

        $this->addSubmit();

        $this->addHtml('currentOrderIdSetting', get_option(self::WOOCOMM_ORDERID_SETTING));
        $this->addHtml('currentStatusUpdateSetting', get_option(self::WOOCOMM_STATUS_UPDATE));
    }

    public function initSettings() {
        register_setting(postaffiliatepro::INTEGRATIONS_SETTINGS_PAGE_NAME, self::WOOCOMM_COMMISSION_ENABLED, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_ORDERID_SETTING, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_PERPRODUCT, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_PRODUCT_ID, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_STATUS_UPDATE, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_DATA1, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_DATA2, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_DATA3, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_DATA4, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_DATA5, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_CAMPAIGN, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_AFFILIATE_APPROVAL, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_TRACK_RECURRING_TOTAL, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_TRACK_RECURRING_SEPARATELY, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
        register_setting(self::WOOCOMM_CONFIG_PAGE, self::WOOCOMM_DEDUCT_FEES, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
    }

    public function addPrimaryConfigMenu() {
        if (get_option(self::WOOCOMM_COMMISSION_ENABLED) == 'true') {
            add_submenu_page('integrations-config-page-handle', 'WooCommerce', 'WooCommerce', 'manage_options', 'woocommintegration-settings-page', array(
                    $this,
                    'printConfigPage'
            ));
        }
    }

    public function printConfigPage() {
        $this->render();
    }

    public function wooHandleCustomThankYouPages($content) {
        if (get_option(self::WOOCOMM_COMMISSION_ENABLED) !== 'true') {
            return $content;
        }
        if (!function_exists('wc_get_order')) {
            return $content;
        }
        // Every branch below gets the WooCommerce order key from the URL and tracks the sale only
        // if the key belongs to the order (see trackCustomThankYouPageSale()), so an order ID alone is not enough.

        // YITH Custom Thank You Page (older URLs), Custom Thank You Page for WooCommerce (wc-custom-thank-you): ?order=<id>&key=<order key>
        if (isset($_GET['order'], $_GET['key']) && $_GET['order'] !== '' && $_GET['key'] !== '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $this->trackCustomThankYouPageSale(absint($_GET['order']), wc_clean(wp_unslash($_GET['key']))); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            return $content;
        }
        // YITH Custom Thank You Page: ?order-received=<id>&key=<order key>&ctpw=<page id>
        if (isset($_GET['ctpw'], $_GET['key'], $_GET['order-received']) && $_GET['ctpw'] !== '' && $_GET['key'] !== '' && $_GET['order-received'] !== '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $this->trackCustomThankYouPageSale(absint($_GET['order-received']), wc_clean(wp_unslash($_GET['key']))); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            return $content;
        }
        // Thank You Page for WooCommerce (formerly Thanks Redirect, wc-thanks-redirect) 4.1+: appends &order_key=<order key>, no order ID
        if (isset($_GET['order_key']) && $_GET['order_key'] !== '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $orderKey = wc_clean(wp_unslash($_GET['order_key'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $this->trackCustomThankYouPageSale(wc_get_order_id_by_order_key($orderKey), $orderKey);
            return $content;
        }
        // CartFlows: ?wcf-order=<id>&wcf-key=<order key>&wcf-sk=<session key>
        if (isset($_GET['wcf-order'], $_GET['wcf-key'], $_GET['wcf-sk']) && $_GET['wcf-order'] !== '' && $_GET['wcf-key'] !== '' && $_GET['wcf-sk'] !== '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $this->trackCustomThankYouPageSale(absint($_GET['wcf-order']), wc_clean(wp_unslash($_GET['wcf-key']))); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            return $content;
        }
        // Custom Thank You Page for WooCommerce by StoreApps: ?ctp_order_id=<id>&ctp_order_key=<order key>
        if (isset($_GET['ctp_order_id'], $_GET['ctp_order_key']) && $_GET['ctp_order_id'] !== '' && $_GET['ctp_order_key'] !== '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $this->trackCustomThankYouPageSale(absint($_GET['ctp_order_id']), wc_clean(wp_unslash($_GET['ctp_order_key']))); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            return $content;
        }
        if (isset($_SERVER['REQUEST_URI']) && sanitize_url(wp_unslash($_SERVER['REQUEST_URI'])) !== '') { // ELEMENTOR
            $reqUri = explode('?', sanitize_url(wp_unslash($_SERVER['REQUEST_URI'])));
            $reqUri = explode('/', substr($reqUri[0], 1, -1)); // e.g. custom-name/order-received/771
            if (isset($_GET['key']) && $_GET['key'] !== '' // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
                && isset($reqUri[1]) && $reqUri[1] == 'order-received' && $reqUri[0] != 'checkout' // as this is the original form
                && isset($reqUri[2]) && $reqUri[2] !== '') {
                $this->trackCustomThankYouPageSale(absint($reqUri[2]), wc_clean(wp_unslash($_GET['key']))); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
                return $content;
            }
        }
        // funnelkit
        if (isset($_GET['wfocu-si']) && sanitize_text_field(wp_unslash($_GET['wfocu-si'])) !== '' && // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            function_exists('WFOCU_Core') && WFOCU_Core()->data->has_valid_session()) {
            $this->_log('FunnelKit - adding sale tracking code for new order');
            $this->wooAddFunnelKitSaleTracker();
        }
        return $content;
    }

    /**
     * Tracks a sale on a custom thank you page, but only if the order key from the URL belongs to the order.
     *
     * @param int    $orderId  Order ID from the URL (0 if the order was not found).
     * @param string $orderKey WooCommerce order key from the URL.
     */
    private function trackCustomThankYouPageSale($orderId, $orderKey) {
        $order = empty($orderId) ? false : wc_get_order($orderId);
        if (empty($order) || !is_string($orderKey) || $orderKey === '' || !$order->key_is_valid($orderKey)) {
            $this->_log('Custom thank you page: order ID and order key do not match, sale not tracked.');
            echo "<!-- Post Affiliate Pro sale tracking error - order not found or invalid order key -->\n";
            return;
        }
        $this->wooAddThankYouPageTrackSale($order->get_id());
    }

    public function wooAddFunnelKitSaleTracker() {
        echo "<!-- Post Affiliate Pro sale tracking (FunnelKit) -->\n";
        $contentToAsync = 'PostAffTracker.setAccountId(' . self::toJsString(postaffiliatepro::getAccountName()) . ");\n";
        $contentToAsync .= 'var papOrderId = wfocu_tracking_data.order_id;'."\n";
        $contentToAsync .= "if (typeof papOrderId == 'undefined' || papOrderId == '') {papOrderId = wfocu_tracking_data.ga_transaction_id}\n";
        $contentToAsync .= "var papTotal = wfocu_tracking_data.total - wfocu_tracking_data.shipping - wfocu_tracking_data.tax;\n";

        $productAttrib = 'id';
        switch (get_option(self::WOOCOMM_PRODUCT_ID)) {
            case 'sku':
                $productAttrib = 'sku';
                break;
            case 'title':
                $productAttrib = 'name';
                break;
            case 'categ':
                $productAttrib = 'category';
        }

        if (get_option(self::WOOCOMM_PERPRODUCT) === 'true') {
            // compute discount value
            $contentToAsync .= "var discount = 1;\n";
            $contentToAsync .= "var fullProductPrice = 0;\n";
            $contentToAsync .= "if (typeof wfocu_tracking_data.additional.coupon_name !== 'undefined') {\n";
            $contentToAsync .= "wfocu_tracking_data.products.forEach(function(prod, i){\n";
            $contentToAsync .= "fullProductPrice += prod.item_total;\n";
            $contentToAsync .= "})};\n";
            $contentToAsync .= "if (fullProductPrice > 0) {\n";
            $contentToAsync .= "discount = papTotal / fullProductPrice;\n";
            $contentToAsync .= "}\n";
        } else {
            // prepare one product only
            $contentToAsync .= "var papProd = '';\n";
            $contentToAsync .= "wfocu_tracking_data.products.forEach(function(prod, i){\n";
            $contentToAsync .= "if (i == 0) {papProd = prod.$productAttrib;}\n";
            $contentToAsync .= "});\n";
        }

        $campaign = '';
        if (get_option(self::WOOCOMM_CAMPAIGN) !== ''
            && get_option(self::WOOCOMM_CAMPAIGN) !== null
            && get_option(self::WOOCOMM_CAMPAIGN) !== 0
            && get_option(self::WOOCOMM_CAMPAIGN) !== '0') {
            $campaign = get_option(self::WOOCOMM_CAMPAIGN);
        }

        if (get_option(self::WOOCOMM_PERPRODUCT) === 'true') {
            $contentToAsync .= "wfocu_tracking_data.products.forEach(function(prod, i){\n";
            $contentToAsync .= "var sale = PostAffTracker.createSale();\n";
            $contentToAsync .= "sale.setTotalCost(prod.item_total * discount);\n";
            $contentToAsync .= "sale.setProductID(prod.$productAttrib);\n";
            $contentToAsync .= 'sale.setOrderID(papOrderId + "(" + (i+1) +")");' . "\n";
            $contentToAsync .= "sale.setCurrency(wfocu_tracking_data.currency);\n";
            $contentToAsync .= "sale.setData1(wfocu_tracking_data.email);\n";
            $contentToAsync .= "if (typeof wfocu_tracking_data.additional.coupon_name !== 'undefined') {sale.setCoupon(wfocu_tracking_data.additional.coupon_name);}\n";
            if ($campaign != '') $contentToAsync .= 'sale.setCampaignID(' . self::toJsString($campaign) . ");\n";
            $contentToAsync .= "PostAffTracker.register();";
            $contentToAsync .= "});\n";
        } else {
            $contentToAsync .= "var sale = PostAffTracker.createSale();\n";
            $contentToAsync .= "sale.setTotalCost(papTotal);\n";
            $contentToAsync .= "sale.setProductID(papProd);\n";
            $contentToAsync .= 'sale.setOrderID(papOrderId + "(1)");'."\n";
            $contentToAsync .= "sale.setCurrency(wfocu_tracking_data.currency);\n";
            $contentToAsync .= "sale.setData1(wfocu_tracking_data.email);\n";
            $contentToAsync .= "if (typeof wfocu_tracking_data.additional.coupon_name !== 'undefined') {sale.setCoupon(wfocu_tracking_data.additional.coupon_name);}\n";
            if ($campaign != '') $contentToAsync .= 'sale.setCampaignID(' . self::toJsString($campaign) . ");\n";
            $contentToAsync .= "PostAffTracker.register();";
        }

        if (get_option(postaffiliatepro::ASYNC_ENABLED) != 'true') {
            $result = postaffiliatepro::getPAPTrackJSDynamicCode().'<script type="text/javascript">';
            $result .= $contentToAsync . "</script>\n";
        } else {
            $result = postaffiliatepro::getPAPTrackJSAsyncCode($contentToAsync);
        }

        echo $result; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tracking code built from JSON-encoded values
    }

    public function wooAddThankYouPageTrackSale($order_id) {
        if (get_option(self::WOOCOMM_COMMISSION_ENABLED) !== 'true') {
            echo "<!-- Post Affiliate Pro sale tracking error - tracking not enabled -->\n";
            return $order_id;
        }
        $order = wc_get_order($order_id);
        if (empty($order)) {
            echo '<!-- Post Affiliate Pro sale tracking error - no order loaded for order ID ' . absint($order_id) . " -->\n";
            return $order_id;
        }
        if (function_exists('WFOCU_Core') && WFOCU_Core()->data->has_valid_session()) {
            // ignore thank you page to prevent duplicates (funnelkit integration)
            $this->saleTrackingCodeAdded = true;
        }
        if ($this->saleTrackingCodeAdded === true) {
            $this->_log('Custom thank you page already tracked the sale.');
            echo "<!-- Post Affiliate Pro sale tracking - already tracked -->\n";
            return $order_id;
        }

        if (isset($_GET['customGateway'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            if (empty($_REQUEST['cm']) || empty($_REQUEST['tx']) || empty($_REQUEST['st'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
                // SKIP THANK YOU PAGE, SALE WILL BE TRACKED FROM PAYPAL IPN
                echo "<!-- Post Affiliate Pro sale tracking - no sale tracker needed -->\n";
                $this->_log('Thank you page sale tracking is skipped (customGateway).');
                return $order_id;
            } else {
                // THIS IS A PDT RESPONSE, NO IPN WILL BE USED/VALIDATED/TRIGGERED, CONTINUE TO THANK YOU PAGE
            }
        }
        // RevCent integration
        $paymentMethod = $order->get_payment_method();
        if ($paymentMethod == 'revcent_payments' || strpos($paymentMethod, 'revcent') !== false) {
            // SKIP THANK YOU PAGE, SALE WILL BE TRACKED FROM REVCENT WEBHOOK
            echo "<!-- Post Affiliate Pro sale tracking - no sale tracker needed -->\n";
            $this->_log('Thank you page sale tracking is skipped (RevCent).');
            return $order_id;
        }
        $this->trackWooOrder($order);
        $this->saleTrackingCodeAdded = true; // in case footer was triggered before custom thank you page
        return $order_id;
    }

    private function trackWooOrder($order) {
        $orderId = $this->getOrderId($order);

        echo "<!-- Post Affiliate Pro sale tracking -->\n";
        $contentToAsync = 'PostAffTracker.setAccountId(' . self::toJsString(postaffiliatepro::getAccountName()) . ');';

        $status = '';
        if (get_option(self::WOOCOMM_STATUS_UPDATE) === 'true') {
        	$orderStatus = $order->get_status();
        	switch ($orderStatus) {
        		case 'completed': $status = 'A'; break;
        		case 'cancelled': 
        		case 'refunded':
        		case 'failed': $status = 'D'; break;
        		default: $status = '';
        	}
        }
        if ($status === 'D') {
        	$this->_log('The order was not successful, no commissions will be created.');
        	return false;
        }

        try {
            if (method_exists($order, 'get_coupon_codes')) { // for newer versions
                $coupons = $order->get_coupon_codes();
            } else {
                $coupons = $order->get_used_coupons();
            }
            $couponCode = implode(',', $coupons);
        } catch (Exception $e) {
            //
        }

        if (get_option(self::WOOCOMM_PERPRODUCT) === 'true') {
            $parentOrderId = $order->get_parent_id();
            if (get_class($order) == 'AWCDP_Order' && !empty($parentOrderId)) {
                $order = wc_get_order($order->get_parent_id());
                $orderId = $this->getOrderId($order);
                // as the order uses the deposit plugin, the original order is definitely not paid so we will set pending status here
                $status = 'P';
            }
            
            $i = 1;
            $count = count($order->get_items());
            foreach ($order->get_items() as $item) {
                $itemprice = $item['line_total'];

                $contentToAsync .= "var sale$i = PostAffTracker.createSale();\n";
                $contentToAsync .= "sale$i.setTotalCost(" . self::toJsString($itemprice) . ");\n";
                $contentToAsync .= "sale$i.setOrderID(" . self::toJsString("$orderId($i)") . ");\n";
                $contentToAsync .= "sale$i.setProductID(" . self::toJsString($this->getTrackingProductID($order, $item)) . ");\n";
                $contentToAsync .= "sale$i.setCurrency(" . self::toJsString($order->get_currency()) . ");\n";
                $contentToAsync .= "sale$i.setCoupon(" . self::toJsString($couponCode) . ");\n";

                for ($d = 1; $d <=5; $d++) {
                    $contentToAsync .= "sale$i.setData$d(" . self::toJsString($this->getTrackingData($order, $d, $item, $couponCode)) . ");\n";
                }
                if (get_option(self::WOOCOMM_CAMPAIGN) !== '' && get_option(self::WOOCOMM_CAMPAIGN) !== null && get_option(self::WOOCOMM_CAMPAIGN) !== 0 && get_option(self::WOOCOMM_CAMPAIGN) !== '0') {
                    $contentToAsync .= "sale$i.setCampaignID(" . self::toJsString(get_option(self::WOOCOMM_CAMPAIGN)) . ");\n";
                }
                if ($status != '') {
                    $contentToAsync .= "sale$i.setStatus(" . self::toJsString($status) . ");\n";
                }

                if ($i != $count) { // delete cookie after sale fix
                    $contentToAsync .= "if (typeof sale$i.doNotDeleteCookies=== 'function') {sale$i.doNotDeleteCookies();}
                    PostAffTracker.register();";
                } else {
                    $contentToAsync .= "if (typeof PostAffTracker.registerOnAllFinished === 'function') {
                            PostAffTracker.registerOnAllFinished();
                        } else {
                            PostAffTracker.register();
                        }";
                }
                $i++;
            }
        } else {
            $contentToAsync .= "var sale = PostAffTracker.createSale();\n";
            $contentToAsync .= 'sale.setTotalCost(' . self::toJsString($this->getSubtotal($order)) . ");\n";
            $contentToAsync .= 'sale.setOrderID(' . self::toJsString("$orderId(1)") . ");\n";
            $contentToAsync .= 'sale.setCurrency(' . self::toJsString($order->get_currency()) . ");\n";
            $contentToAsync .= 'sale.setProductID(' . self::toJsString($this->getTrackingProductIDsLine($order)) . ");\n";
            for ($d = 1; $d <=5; $d++) {
                $contentToAsync .= "sale.setData$d(" . self::toJsString($this->getTrackingData($order, $d, null, $couponCode)) . ");\n";
            }
            $contentToAsync .= 'sale.setCoupon(' . self::toJsString($couponCode) . ");\n";

            if (get_option(self::WOOCOMM_CAMPAIGN) !== '' && get_option(self::WOOCOMM_CAMPAIGN) !== null && get_option(self::WOOCOMM_CAMPAIGN) !== 0 && get_option(self::WOOCOMM_CAMPAIGN) !== '0') {
                $contentToAsync .= 'sale.setCampaignID(' . self::toJsString(get_option(self::WOOCOMM_CAMPAIGN)) . ");\n";
            }
            if ($status != '') {
                $contentToAsync .= 'sale.setStatus(' . self::toJsString($status) . ");\n";
            }

            $contentToAsync .= 'PostAffTracker.register();';
        }
        
        if (get_option(postaffiliatepro::ASYNC_ENABLED) != 'true') {
            $result = postaffiliatepro::getPAPTrackJSDynamicCode().'<script type="text/javascript">';
            $result .= $contentToAsync . "</script>\n";
        } else {
            $result = postaffiliatepro::getPAPTrackJSAsyncCode($contentToAsync);
        }
        
        echo $result; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tracking code built from JSON-encoded values

        return true;
    }

    private function trackWooOrderRemote($order, $affiliateId = null, $orderRefunds = null) {
        $orderId = $this->getOrderId($order, false);

        if (get_option(self::WOOCOMM_PERPRODUCT) === 'true') {
            $i = 1;
            $count = count($order->get_items());
            
            $status = '';
            if (get_option(self::WOOCOMM_STATUS_UPDATE) === 'true') {
            	$orderStatus = $order->get_status();
            	switch ($orderStatus) {
            		case 'completed': $status = 'A'; break;
            		case 'cancelled':
            		case 'refunded':
            		case 'failed': $status = 'D'; break;
            		default: $status = '';
            	}
            }
	        if ($status === 'D') {
	        	$this->_log('The order was not successful, no commissions will be created.');
	        	return false;
	        }
	        
	        $parentOrderId = $order->get_parent_id();
	        if (get_class($order) == 'AWCDP_Order' && !empty($parentOrderId)) {
	            $order = wc_get_order($order->get_parent_id());
	            $orderId = $this->getOrderId($order);
	        }

            foreach ($order->get_items() as $item) {
                if (!empty($orderRefunds)) {
                    if (in_array($item['product_id'], $orderRefunds)) {
                        // this item was refunded, ignore it
                        continue;
                    }
                }
                $itemprice = $item['line_total'];
                $couponCode = '';

                try { //if coupon has been used, set the last one in the setCoupon() parameter
                    if (method_exists($order, 'get_coupon_codes')) { // for newer versions
                        $coupons = $order->get_coupon_codes();
                    } else {
                        $coupons = $order->get_used_coupons();
                    }

                    $couponCode = urlencode(implode(',', $coupons));
                } catch (Exception $e) {
                    $this->_log('Getting coupon failed, error: '.$e->getMessage());
                }

                $query = 'AccountID='.postaffiliatepro::getAccountName()."&TotalCost=$itemprice&OrderID=" . $orderId . "($i)";
                $query .= '&ProductID=' . urlencode($this->getTrackingProductID($order, $item));
                $query .= '&Currency=' . $order->get_currency() . "&Coupon=$couponCode";

                for ($d = 1; $d <=5; $d++) {
                    $query .= "&Data$d=".urlencode($this->getTrackingData($order, $d, $item, $couponCode));
                }

                if (get_option(self::WOOCOMM_CAMPAIGN) !== '' && get_option(self::WOOCOMM_CAMPAIGN) !== null && get_option(self::WOOCOMM_CAMPAIGN) !== 0 && get_option(self::WOOCOMM_CAMPAIGN) !== '0') {
                    $query .= '&CampaignID='.get_option(self::WOOCOMM_CAMPAIGN);
                }

                if ($affiliateId != null) {
                    $query .= "&AffiliateID=$affiliateId";
                }

                if ($i != $count) { // delete cookie after sale fix
                    $query .= '&DoNotDeleteCookies=Y';
                }
                self::sendRequest(postaffiliatepro::parseSaleScriptPath(), $query);
                $i++;
            }
        } else {
            if (method_exists($order, 'get_coupon_codes')) { // for newer versions
                $coupons = $order->get_coupon_codes();
            } else {
                $coupons = $order->get_used_coupons();
            }
            $couponCode = urlencode(implode(',', $coupons));
            $query = 'AccountID='.postaffiliatepro::getAccountName().'&TotalCost=' . $this->getSubtotal($order, $orderRefunds) . '&OrderID=' . $orderId . '(1)';
            $query .= '&ProductID=' . urlencode($this->getTrackingProductIDsLine($order));
            $query .= '&Currency=' . $order->get_currency() . '&Coupon=' . $couponCode;

            for ($d = 1; $d <=5; $d++) {
                $query .= "&Data$d=" . urlencode($this->getTrackingData($order, $d, null, $couponCode));
            }

            if (get_option(self::WOOCOMM_CAMPAIGN) !== '' && get_option(self::WOOCOMM_CAMPAIGN) !== null && get_option(self::WOOCOMM_CAMPAIGN) !== 0 && get_option(self::WOOCOMM_CAMPAIGN) !== '0') {
                $query .= '&CampaignID=' . get_option(self::WOOCOMM_CAMPAIGN);
            }

            if ($affiliateId != null) {
                $query .= "&AffiliateID=$affiliateId";
            }

            self::sendRequest(postaffiliatepro::parseSaleScriptPath(), $query);
        }
    }

    private function getSubtotal($order, $orderRefunds = 0) {
        $subtotal = $order->get_total() - $order->get_total_tax() - $order->get_shipping_total();
        
        if (!empty($orderRefunds) && !is_array($orderRefunds)) {
            $subtotal -= $orderRefunds;
        }
        
        if (get_option(self::WOOCOMM_DEDUCT_FEES) === 'true') {
            foreach ($order->get_fees() as $fee) {
                $subtotal -= $fee->get_total();
            }
        }
        return $subtotal;
    }
    
    private function getTrackingProductID($order, $item) {
        $product = $item->get_product();
        try {
            $productId = $item->get_product_id();
        } catch (Exception $e) {
            $productId = $product->get_id();
        }

        switch (get_option(self::WOOCOMM_PRODUCT_ID)) {
            case 'id':
                return $productId;
            case 'sku':
                if (!empty($product->get_sku())) {
                    return $product->get_sku();
                } else {
                    return $productId;
                }
            case 'var':
                $variationId = $productId;
                try {
                    $variationId = $item->get_variation_id();
                } catch (Exception $e) {
                    if ($product->is_type('variation')) {
                        $variationId = $product->get_variation_id();
                    }
                }
                return ($variationId === 0) ? $productId : $variationId;
            case 'categ':
                $categories = explode(',', wc_get_product_category_list($productId,','));
                return wp_strip_all_tags($categories[0]);
            case 'tag':
                $tags = explode(',', wc_get_product_tag_list($productId,','));
                return wp_strip_all_tags($tags[0]);
            case 'role':
                try {
                    $user = new WP_User($order->get_user_id());
                    if (isset($user->roles[0])) {
                        return $user->roles[0];
                    } else {
                        break;
                    }
                } catch (Exception $e) {
                    break;
                }
            case 'title':
                return $product->get_name();
        }
        return '';
    }

    private function getTrackingProductIDsLine($order) {
        $productSelection = get_option(self::WOOCOMM_PRODUCT_ID);
        if (empty($productSelection)) {
            return '';
        }

        $line = '';
        foreach ($order->get_items() as $item) {
            $line .= $this->getTrackingProductID($order, $item) . ', ';
        }
        if (!empty($line)) {
            $line = substr($line, 0, -2);
        }
        return $line;
    }

    private function getTrackingData($order, $n, $item = null, $coupon = '') {
        $product = null;
        if ($item != null) {
            $product = $item->get_product();
        }
        $data = get_option(constant('self::WOOCOMM_DATA'.$n));
        switch ($data) {
            case 'id':
                if ($order->get_user_id() != '') {
                    return $order->get_user_id();
                }
                return crc32($order->get_billing_email());
            case 'email':
                return $order->get_billing_email();
            case 'name':
                return $order->get_billing_first_name().' '.$order->get_billing_last_name();
            case 'phone':
                return $order->get_billing_phone();
            case 'pmethod':
                return $order->get_payment_method_title();
            case 'discount':
                return $order->get_total_discount();
            case 'coupon':
                return $coupon;
            case 'title':
                if ($product != null) {
                    return get_the_title($product->get_id());
                } else {
                    return '';
                }
            case 'order':
                return '#'.$order->get_order_number();
            case 'order_note':
                return $this->getOrderNote($order->get_id());
            default: return '';
        }
    }

    private function getOrderNote($orderId) {
        $post = get_post($orderId);
        if (!$post) {
            return '';
        }
        return substr($post->post_excerpt, 0, 255);
    }

    /**
     * Approves the pending affiliate linked to the customer when a paid order contains a product from
     * "Affiliate approval on specific product". Runs once per order; guest orders and customers without
     * a linked affiliate approve nobody, and affiliates in any other status are left unchanged.
     */
    public function wooApproveAffiliateForPaidOrder($orderId): void {
        if (get_option(self::WOOCOMM_COMMISSION_ENABLED) !== 'true' || get_option(self::WOOCOMM_AFFILIATE_APPROVAL) == '') {
            return;
        }
        $order = wc_get_order($orderId);
        if (empty($order) || !$order->is_paid() || $order->get_meta(self::WOOCOMM_AFFILIATE_APPROVAL_DONE) === 'Y'
            || !$this->orderContainsApprovalProduct($order)) {
            return;
        }
        // marked first: the payment and the status change hooks can both run for one order in one request
        $order->update_meta_data(self::WOOCOMM_AFFILIATE_APPROVAL_DONE, 'Y');
        $order->save_meta_data();

        $customerId = (int) $order->get_customer_id();
        $affiliateId = ($customerId > 0) ? self::getLinkedAffiliateId($customerId) : '';
        if ($affiliateId === '') {
            $this->_log('Affiliate approval: order ' . $order->get_id() . ' has no customer linked to an affiliate, nobody approved');
            return;
        }
        $session = $this->getApiSession();
        if ($session === null || $session === '0') {
            $this->_log('Affiliate approval: no session to PAP, affiliate ' . $affiliateId . ' not approved for order ' . $order->get_id());
            return;
        }
        $affiliate = $this->loadAffiliateById($affiliateId, $session);
        if ($affiliate === null) {
            return;
        }
        if ($affiliate->getStatus() !== self::AFFILIATE_STATUS_PENDING) {
            $this->_log('Affiliate approval: affiliate ' . $affiliateId . ' is not pending (status ' . $affiliate->getStatus() . '), status not changed');
            return;
        }
        $this->changeAffiliateStatus($affiliateId, self::AFFILIATE_STATUS_APPROVED, $session);
    }

    private function orderContainsApprovalProduct($order): bool {
        $approvalProducts = array_map('trim', explode(';', get_option(self::WOOCOMM_AFFILIATE_APPROVAL)));
        $orderedProducts = explode(', ', $this->getTrackingProductIDsLine($order));
        foreach ($orderedProducts as $item) {
            if ($item !== '' && in_array($item, $approvalProducts)) {
                return true;
            }
        }
        return false;
    }

    public function wooOrderStatusChanged($orderId, $old_status, $new_status) {
        if (get_option(self::WOOCOMM_STATUS_UPDATE) !== 'true') {
            return false;
        }

        $this->_log('Received status: ' . $new_status);

        switch ($new_status) {
            case 'completed':
                $status = 'A';
                break;
            case 'processing':
            case 'on-hold':
                $status = 'P';
                break;
            case 'cancelled':
            case 'failed':
                $status = 'D';
                break;
            case 'refunded':
                return $this->refundTransaction($orderId);
            default:
                $status = '';
        }

        if ($status == '') {
            $this->_log('Unsupported status ' . $new_status);
            return false;
        }

        $orderId = $this->getOrderId(wc_get_order($orderId));

        return $this->changeOrderStatus($orderId, $status);
    }

    private function refundTransaction($orderId) {
        $limit = 100;
        $isSubscription = false;
        if (function_exists('wcs_get_subscriptions_for_order') &&
                get_option(self::WOOCOMM_TRACK_RECURRING_SEPARATELY) !== 'true') { // we will have to refund one of the recurring commissions
            $subscriptions = wcs_get_subscriptions_for_order($orderId);
            if (!empty($subscriptions)) {
                foreach ($subscriptions as $key => $value) { // take the first and leave
                    $orderId = $key;
                    $limit = 1;
                    $isSubscription = true;
                    break;
                }
            }
        }
        if (!$isSubscription && get_option(self::WOOCOMM_ORDERID_SETTING) === self::WOOCOMM_ORDER_NUMBER) {
            $order = wc_get_order($orderId);
            $orderId = $order->get_order_number();
        }

        $session = $this->getApiSession();
        if ($session === null || $session === '0') {
            $this->_log('We have no session to PAP installation! Transaction status change failed.');
            return false;
        }
        $ids = $this->getTransactionIDsByOrderID($orderId, $session, 'A,P', $limit);
        if (empty($ids)) {
            $this->_log('Nothing to change, the commission does not exist in PAP');
            return true;
        }

        $request = new Gpf_Rpc_FormRequest('Pap_Merchants_Transaction_TransactionsForm', 'makeRefundChargeback', $session);
        $request->addParam('ids', new Gpf_Rpc_Array($ids));
        $request->addParam('status', 'R');
        $request->addParam('merchant_note', 'Refunded automatically from WooCommerce');
        $request->addParam('refund_multitier', 'Y');
        try {
            $request->sendNow();
        } catch (Exception $e) {
            $this->_log('A problem occurred while transaction status change with API: ' . $e->getMessage());
            return false;
        }

        return true;
    }

    public function wooSubscriptionStatusChanged($orderId, $old_status, $new_status) {
        if ($new_status !== 'cancelled') {
            return false;
        }
        $session = $this->getApiSession();
        if ($session === null || $session === '0') {
            $this->_log('We have no session to PAP installation! Transaction status change failed.');
            return;
        }
        // load recurring order ID
        $request = new Gpf_Rpc_GridRequest('Pap_Features_RecurringCommissions_RecurringCommissionsGrid', 'getRows', $session);
        $request->addFilter('orderid', 'L', $orderId . '(%');
        $recurringIds = array();
        try {
            $request->sendNow();
            $grid = $request->getGrid();
            $recordset = $grid->getRecordset();
            foreach ($recordset as $rec) {
                $recurringIds[] = $rec->get('orderid');
            }
        } catch (Exception $e) {
            $this->_log('A problem occurred while loading recurring commissions: ' . $e->getMessage());
            return false;
        }

        if (empty($recurringIds)) {
            $this->_log('Nothing to change, the commission does not exist in PAP');
            return false;
        }

        $request = new Gpf_Rpc_FormRequest('Pap_Features_RecurringCommissions_RecurringCommissionsForm', 'changeStatus', $session);
        $request->addParam('ids', new Gpf_Rpc_Array($recurringIds));
        $request->addParam('status', 'D');
        try {
            $request->sendNow();
        } catch (Exception $e) {
            $this->_log('A problem occurred while transaction status change with API: ' . $e->getMessage());
            return false;
        }

        return true;
    }

    public function wooRecurringCommission($renewal_order, $subscription) {
        if (!is_object($subscription)) {
            $subscription = wcs_get_subscription($subscription);
        }

        if (!is_object($renewal_order)) {
            $renewal_order = wc_get_order($renewal_order);
        }

        // try to recur a commission with order ID $subscription->id
        $session = $this->getApiSession();
        if ($session === null || $session === '0') {
            $this->_log('We have no session to PAP installation! Recurring commission failed.');
            return $renewal_order;
        }

        $recurringSubtotal = false;
        if (get_option(self::WOOCOMM_TRACK_RECURRING_TOTAL) === 'true') {
            $recurringSubtotal = $renewal_order->get_total() - $renewal_order->get_total_tax() - $renewal_order->get_shipping_total();
        }
        if (!$this->fireRecurringCommissions($session, $subscription->id . '(1)', $recurringSubtotal)) {
            // creating recurring commissions failed, create a new commission instead
            $this->_log('Creating new commissions with order ID ' . $renewal_order->id . '(1)');
            $this->trackWooOrderRemote($renewal_order);
        }

        return $renewal_order;
    }

    public function wooAutoshipCommission($order_id, $schedule_id) {
        // can work only with lifetime relations, no way to use recurring commissions
        $renewal_order = wc_get_order($order_id);
        $this->_log('Creating new commissions with order ID ' . $renewal_order->id . '(1)');
        $this->trackWooOrderRemote($renewal_order);
        return $renewal_order;
    }

    public function wooModifyPaypalArgs($array) {
        if (strpos($array['notify_url'], '?')) {
            $array['notify_url'] .= '&';
        } else {
            $array['notify_url'] .= '?';
        }
        if (isset($_REQUEST['pap_custom'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $array['notify_url'] .= 'pap_custom=' . sanitize_text_field(wp_unslash($_REQUEST['pap_custom'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
        }
        if (isset($_REQUEST['pap_IP']) && ($ip = filter_var(wp_unslash($_REQUEST['pap_IP']), FILTER_VALIDATE_IP))) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $array['notify_url'] .= '&pap_IP=' . $ip;
        }
        if (strpos($array['return'], '?')) {
            $array['return'] .= '&';
        } else {
            $array['return'] .= '?';
        }
        $array['return'] .= 'customGateway=paypal';
        return $array;
    }

    public function wooProcessPaypalIPN($post_data) {
        $this->_log('PayPal IPN received: '.print_r($post_data,true)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r -- written only when the Debugging setting is enabled
        $post_data['payment_status'] = strtolower($post_data['payment_status']);
        if (empty($post_data['custom'])) {
            $this->_log('PayPal IPN received but didn\'t find anything in custom, expected WooCommerce order details, stopping.');
            return false;
        }
        if (!$order = $this->get_paypal_order($post_data['custom'])) {
            $this->_log('PayPal IPN received but couldn\'t load the WooCommerce order for the IPN, stopping. Content of custom was '.$post_data['custom']);
            return false;
        }

        if ($post_data['payment_status'] === 'completed') {
            $orderId = $this->getOrderId($order, false);
            if (get_option(self::WOOCOMM_PERPRODUCT) === 'true') {
                $i = 1;
                $count = count($order->get_items());
                foreach ($order->get_items() as $item) {
                    $itemprice = $item['line_total'];
                    $couponCode = '';

                    try { //if coupon has been used, set the last one in the setCoupon() parameter
                        if (method_exists($order, 'get_coupon_codes')) { // for newer versions
                            $coupons = $order->get_coupon_codes();
                        } else {
                            $coupons = $order->get_used_coupons();
                        }
                        $couponCode = $this->resolveCoupons($coupons);
                    } catch (Exception $e) {
                        //echo "<!--Error: ".$e->getMessage()."-->";
                    }

                    $query = '';
                    if (isset($_GET['pap_custom'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
                        $query = 'AccountId=' . substr(sanitize_text_field(wp_unslash($_GET['pap_custom'])), 0, 8) . '&visitorId=' . substr(sanitize_text_field(wp_unslash($_GET['pap_custom'])), -32); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
                    }
                    if (isset($_GET['pap_IP']) && ($ip = filter_var(wp_unslash($_GET['pap_IP']), FILTER_VALIDATE_IP))) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
                        $query .= '&ip=' . $ip;
                    }
                    $query .= "&TotalCost=$itemprice&OrderID=" . $orderId . "($i)";
                    $query .= '&ProductID=' . urlencode($this->getTrackingProductID($order, $item));
                    $query .= '&Currency=' . $order->get_currency() . "&Coupon=$couponCode";

                    for ($d = 1; $d <= 5; $d++) {
                        $query .= "&Data$d=" . urlencode($this->getTrackingData($order, $d, $item, $couponCode));
                    }

                    if (get_option(self::WOOCOMM_CAMPAIGN) !== '' && get_option(self::WOOCOMM_CAMPAIGN) !== null && get_option(self::WOOCOMM_CAMPAIGN) !== 0 && get_option(self::WOOCOMM_CAMPAIGN) !== '0') {
                        $query .= '&CampaignID=' . get_option(self::WOOCOMM_CAMPAIGN);
                    }

                    if ($i != $count) { // delete cookie after sale fix
                        $query .= '&DoNotDeleteCookies=Y';
                    }
                    $this->_log('PayPal sending tracking request to PAP for '.$query);
                    self::sendRequest(postaffiliatepro::parseSaleScriptPath(), $query);
                    $i++;
                }
            } else {
                if (method_exists($order, 'get_coupon_codes')) { // for newer versions
                    $coupons = $order->get_coupon_codes();
                } else {
                    $coupons = $order->get_used_coupons();
                }
                $couponCode = implode(',', $coupons);

                $query = '';
                if (isset($_GET['pap_custom'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
                    $query = 'AccountId=' . substr(sanitize_text_field(wp_unslash($_GET['pap_custom'])), 0, 8) . '&visitorId='. // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
                        substr(sanitize_text_field(wp_unslash($_GET['pap_custom'])), -32); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
                }
                if (isset($_GET['pap_IP']) && ($ip = filter_var(wp_unslash($_GET['pap_IP']), FILTER_VALIDATE_IP))) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
                    $query .= '&ip=' . $ip;
                }
                $query .= '&TotalCost=' . $this->getSubtotal($order) . '&OrderID=' . $orderId . '(1)';
                $query .= '&ProductID=' . urlencode($this->getTrackingProductIDsLine($order));
                $query .= '&Currency=' . $order->get_currency() . '&Coupon=' . $couponCode;

                for ($d = 1; $d <= 5; $d++) {
                    $query .= "&Data$d=" . urlencode($this->getTrackingData($order, $d, null, $couponCode));
                }

                if (get_option(self::WOOCOMM_CAMPAIGN) !== '' && get_option(self::WOOCOMM_CAMPAIGN) !== null && get_option(self::WOOCOMM_CAMPAIGN) !== 0 && get_option(self::WOOCOMM_CAMPAIGN) !== '0') {
                    $query .= '&CampaignID=' . get_option(self::WOOCOMM_CAMPAIGN);
                }
                $this->_log('PayPal sending tracking request to PAP for '.$query);
                self::sendRequest(postaffiliatepro::parseSaleScriptPath(), $query);
            }
            return true;
        }
        return false;
    }

    private function get_paypal_order($raw_custom) {
        if (($custom = json_decode($raw_custom)) && is_object($custom)) {
            $order_id = $custom->order_id;
            $order_key = $custom->order_key;
        } elseif (preg_match('/^a:2:{/', $raw_custom) && !preg_match('/[CO]:\+?[0-9]+:"/', $raw_custom) && ($custom = maybe_unserialize($raw_custom))) {
            $order_id = $custom[0];
            $order_key = $custom[1];
        } else {
            $this->_log('PayPal IPN handling: Order ID and key were not found in "custom".');
            return false;
        }

        if (!$order = wc_get_order($order_id)) {
            // We have an invalid $order_id, probably because invoice_prefix has changed.
            $order_id = wc_get_order_id_by_order_key($order_key);
            $order = wc_get_order($order_id);
        }

        if (!$order || $order->get_order_key() !== $order_key) {
            $this->_log('PayPal IPN handling: Order keys do not match.');
            return false;
        }

        return $order;
    }

    private function resolveCoupons(array $coupons) {
        $version = get_option(postaffiliatepro::PAP_VERSION);
        $versionArray = explode('.', $version);
        $minVersion = array(0 => '5', 1 => '9', 2 => '8', 3 => '8');
        $problem = false;

        if ($version != '') {
            if ($versionArray[0] < $minVersion[0]) {
                $problem = true;
            } elseif ($versionArray[0] == $minVersion[0]) {
                if ($versionArray[1] < $minVersion[1]) {
                    $problem = true;
                } elseif ($versionArray[1] == $minVersion[1]) {
                    if ($versionArray[2] < $minVersion[2]) {
                        $problem = true;
                    } elseif ($versionArray[2] == $minVersion[2]) {
                        if ($versionArray[3] < $minVersion[3]) {
                            $problem = true;
                        }
                    }
                }
            }
        } else {
            $problem = true;
        }

        if ($problem) {
            $couponToBeUsed = (count($coupons) > 1 ? count($coupons) - 1 : 0);
            return $coupons[$couponToBeUsed];
        }
        return implode(',', $coupons);
    }

    private function getOrderId($order, $checkSubscription = true) {
        $orderId = $order->get_id();
        if ($checkSubscription && function_exists('wcs_get_subscriptions_for_order') &&
                get_option(self::WOOCOMM_TRACK_RECURRING_SEPARATELY) !== 'true') {
            $subscriptions = wcs_get_subscriptions_for_order($orderId);
            if (!empty($subscriptions)) {
                foreach ($subscriptions as $key => $value) { // take the first and leave
                    return $key;
                }
            }
        }
        if (get_option(self::WOOCOMM_ORDERID_SETTING) === self::WOOCOMM_ORDER_NUMBER) {
            $orderId = $order->get_order_number();
        }
        return $orderId;
    }

    public function addHiddenFieldToPaymentForm($return = false) {
        postaffiliatepro::addHiddenFieldToPaymentForm($return);
        postaffiliatepro::addHiddenFieldToRegistrationForm(); // to support parent affiliate for signup
    }

    public function wooAddRefIdToOrderMetaData($orderId, $postedData, $order) {
        $parent = isset($_POST['pap_parent']) ? sanitize_text_field(wp_unslash($_POST['pap_parent'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
        if ($parent !== '') {
            add_post_meta($orderId, 'Affiliate', $parent);
        }
        $visitorId = isset($_POST['pap_custom']) ? sanitize_text_field(wp_unslash($_POST['pap_custom'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
        if ($visitorId !== '') {
            add_post_meta($orderId, 'Visitor ID', $visitorId);
        }
    }
    
    public function wooAddMetaToRevCent($saleArray) {
        if ($saleArray['type'] == 'sale'
                && $saleArray['method'] == 'create'
                && isset($_REQUEST['pap_custom']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
                && $_REQUEST['pap_custom'] != 'null' // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
                && $_REQUEST['pap_custom'] != 'default1null') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            $visitorObj = new stdClass();
            $visitorObj->name = 'visitorid';
            $visitorObj->value = strval(sanitize_text_field(wp_unslash($_REQUEST['pap_custom']))); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request from a third-party form, redirect or payment notification that carries no nonce; values are sanitized
            array_push($saleArray['metadata'], $visitorObj);
        }
        return $saleArray;
    }

    public function addRecomputionMetaBox($post_type, $post) {
        if ($post_type !== 'shop_order') {
            return;
        }

        $papwc = new postaffiliatepro_Form_Settings_WooComm();
        add_meta_box('wc-pap-recompute-commissions',
            'Post Affiliate Pro',
            array(
                $papwc,
                'papRecomputeCommissions'
            ),
            'shop_order',
            'side',
            'high'
        );

        wp_enqueue_script('jquery');
        wp_add_inline_script('jquery', "jQuery(function($) {
            $('#pap-recompute').on('click', function() {
                $('#papRecomputionNote.p').hide();
                $('#pap-recompute').val('...".__('working', 'postaffiliatepro')."');
                papRecomputeCommissions($('#pap-recompute-orderid').val());
        	});

            function papRecomputeCommissions(orderid) {
                var d = {
                	action: 'pap_recompute_ajax',
                	order_id: orderid,
                	nonce: $('#pap_recompute_nonce').val()
                };

                $.post(ajaxurl, d, function(response) {
                	if (response.success === true) {
                        $('#pap-recompute').css('background-color','#DDFFAA');
                        $('#pap-recompute').css('color','#44AA55');
                        $('#pap-recompute').css('border-color','#AAFF44');
                        $('#pap-recompute').val('Done');
                	} else {
                		$('#pap-recompute').val('Error');
                        $('#papRecomputionNote').html(response.data.error);
                        $('#papRecomputionNote').show();
                	}
                });
            }
        });");
    }

    public function papRecomputeCommissions(WP_Post $post) {
    	echo '
    	    <div id="papRecomputionContent">
    	        <div id="papRecomputionText">
    	           '.esc_html__('If number of products, their cost or order cost changed, you can recompute commission for the order. Clicking the button will load, decline/refund and re-create the commission.', 'postaffiliatepro')
    	        .'</div>
    	        <div class="note_content" id="papRecomputionNote">
			    </div>
    	            <input type="hidden" id="pap-recompute-orderid" name="pap-recompute-orderid" value="'.esc_attr($post->ID).'" />';
        wp_nonce_field('pap_recompute_commission', 'pap_recompute_nonce');
        echo '<input id="pap-recompute" type="button" class="button" value="Recompute Commission" />
            </div>';
    }

    public function recomputeCommissionAjaxCallback() {
        if (!check_ajax_referer('pap_recompute_commission', 'pap_recompute_nonce', false)) {
            wp_send_json_error(['error' => __('Invalid nonce.', 'postaffiliatepro')]);
            wp_die();
        }

        try {
            if (!current_user_can('edit_shop_orders')) {
                throw new Exception(__('You do not have enough permissions to manipulate orders!', 'postaffiliatepro'));
            }

            if (!isset($_POST['order_id']) || ($_POST['order_id'] == '')) {
                throw new Exception(__('Order ID is missing in the request. Something is wrong! Contact the plugin developer.', 'postaffiliatepro'));
            }
            $orderId = sanitize_text_field(wp_unslash($_POST['order_id']));

            // try to load commission
            $session = $this->getApiSession();
            if ($session === null || $session === '0') {
                throw new Exception(__('We have no session to PAP installation! Recomputing is not possible right now.', 'postaffiliatepro'));
            }

            $order = wc_get_order($orderId);
            $orderIdForLoadingFromPap = $this->getOrderId($order, false);
            $ids = $this->getTransactionIDsByOrderID($orderIdForLoadingFromPap, $session, 'A,P');
            if (empty($ids)) {
                throw new Exception(__('There is no approved or pending commission for this order. Nothing to recompute.', 'postaffiliatepro'));
            }

            $commissionRecordset = $this->loadTransactionsByOrderID($orderIdForLoadingFromPap, $session, 'A,P');

            $affiliateId = null;
            foreach ($commissionRecordset as $row) {
                $affiliateId = $row->get('userid');
                break;
            }
            if ($affiliateId == null) {
                throw new Exception(__('Could not load affiliate info from commission.', 'postaffiliatepro'));
            }

            // refund and track again
            if ($this->refundTransaction($orderId)) {
                $orderRefunds = null;
                if (get_option(self::WOOCOMM_PERPRODUCT) !== 'true') {
                    $orderRefunds = $order->get_total_refunded();
                } else { // per product
                    $orderRefunds = array();
                    foreach ($order->get_refunds() as $refund) {
                        // Loop through the order refund line items
                        foreach ($refund->get_items() as $item_id => $item) {
                            $orderRefunds[] = $item_id;
                        }
                    }
                }

                $this->trackWooOrderRemote($order, $affiliateId, $orderRefunds);
            } else {
                throw new Exception('Refunding was not successful!', 'postaffiliatepro');
            }

            wp_send_json_success();
        } catch (Exception $e) {
            wp_send_json_error(array('error' => $e->getMessage()));
        }
        wp_die();
    }
}

$postaffiliatepro_SubmenuPriority = 52;
$postaffiliatepro_IntegrationWooComm = new postaffiliatepro_Form_Settings_WooComm();
add_action('admin_init', array(
    $postaffiliatepro_IntegrationWooComm,
    'initSettings'
), 99);
add_action('admin_menu', array(
    $postaffiliatepro_IntegrationWooComm,
    'addPrimaryConfigMenu'
), $postaffiliatepro_SubmenuPriority);
add_filter('wp_footer', array(
    $postaffiliatepro_IntegrationWooComm,
    'wooHandleCustomThankYouPages'
), 99);
add_action('woocommerce_thankyou', array(
    $postaffiliatepro_IntegrationWooComm,
    'wooAddThankYouPageTrackSale'
));
add_action('woocommerce_checkout_before_order_review', array(
    $postaffiliatepro_IntegrationWooComm,
    'addHiddenFieldToPaymentForm'
));
add_action('woocommerce_order_status_changed', array(
    $postaffiliatepro_IntegrationWooComm,
    'wooOrderStatusChanged'
), 99, 3);
// affiliate approval on specific product - only for paid orders
add_action('woocommerce_payment_complete', array(
    $postaffiliatepro_IntegrationWooComm,
    'wooApproveAffiliateForPaidOrder'
), 99);
add_action('woocommerce_order_status_processing', array(
    $postaffiliatepro_IntegrationWooComm,
    'wooApproveAffiliateForPaidOrder'
), 99);
add_action('woocommerce_order_status_completed', array(
    $postaffiliatepro_IntegrationWooComm,
    'wooApproveAffiliateForPaidOrder'
), 99);
add_action('woocommerce_subscription_status_changed', array(
    $postaffiliatepro_IntegrationWooComm,
    'wooSubscriptionStatusChanged'
), 99, 3);
add_filter('wcs_renewal_order_created', array(
    $postaffiliatepro_IntegrationWooComm,
    'wooRecurringCommission'
), 99, 2);
add_filter('wc_autoship_payment_complete', array(
    $postaffiliatepro_IntegrationWooComm,
    'wooAutoshipCommission'
), 99, 2);
add_action('add_meta_boxes', array(
    $postaffiliatepro_IntegrationWooComm,
    'addRecomputionMetaBox'
), 99, 2);
add_action('woocommerce_checkout_order_processed', array(
    $postaffiliatepro_IntegrationWooComm,
    'wooAddRefIdToOrderMetaData'
), 99, 3);
// WooCommerce PayPal
add_filter('woocommerce_paypal_args', array(
    $postaffiliatepro_IntegrationWooComm,
    'wooModifyPaypalArgs'
), 99);
add_action('valid-paypal-standard-ipn-request', array(
    $postaffiliatepro_IntegrationWooComm,
    'wooProcessPaypalIPN'
));
// WooCommerce RevCent
add_filter('revcent_payload_request_args', array(
    $postaffiliatepro_IntegrationWooComm,
    'wooAddMetaToRevCent'
), 99);
// AJAX
add_action('wp_ajax_pap_recompute_ajax', array(
    $postaffiliatepro_IntegrationWooComm,
    'recomputeCommissionAjaxCallback'
), 99);
