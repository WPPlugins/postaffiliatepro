<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('postaffiliatepro_Base')) {
    class postaffiliatepro_Base {
        const IMG_PATH = 'resources/img/';
        const URL_SEPARATOR = '/';
        const CSS_PATH = 'resources/css/';
        const UNSUCCESSFUL_LOGIN_COUNT = 'pap-unsuccessful-login-counter';
        const FIRST_UNSUCCESSFUL_LOGIN = 'pap-first-unsuccessful-login';
        const UNSUCCESSFUL_LOGIN_TIME_LIMIT = 900;
        // user meta holding the ID of the PAP affiliate that belongs to the WordPress user
        const AFFILIATE_ID_USER_META = 'postaffiliatepro_affiliate_id';
        private static $session = null;
        private static $campaignHelper = null;
        private $error = '';

        public static function _log($message) {
            if (get_option(postaffiliatepro_Form_Settings_Debugging::DEBUGGING_ENABLED) === 'true') {
                $logFile = postaffiliatepro_Form_Settings_Debugging::getLogFile(true);
                $filesystem = postaffiliatepro_Form_Settings_Debugging::getFilesystem();
                if ($logFile === null || $filesystem === null) {
                    return true;
                }

                if (is_array($message) || is_object($message)) {
                    $message = print_r($message, true); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r -- written only when the Debugging setting is enabled
                }

                $logs = '';
                if ($filesystem->exists($logFile)) {
                    $logs = $filesystem->get_contents($logFile);
                }

                $newLog = gmdate('Y.m.d H:i:s', time()) . ' ' . $message . "\n";

                $filesystem->put_contents($logFile, $logs.$newLog, FS_CHMOD_FILE);
            }
            return true;
        }

        /**
         * sanitize_callback for checkbox settings - the form posts 'true' when checked, nothing when unchecked.
         */
        public static function sanitizeCheckbox($value): string {
            return ($value === 'true') ? 'true' : '';
        }

        /**
         * sanitize_callback for a group of checkboxes stored as one array option (name[key] = 'true').
         */
        public static function sanitizeCheckboxArray($value): array {
            if (!is_array($value)) {
                return [];
            }
            $result = [];
            foreach ($value as $key => $checked) {
                if ($checked === 'true') {
                    $result[sanitize_text_field((string) $key)] = 'true';
                }
            }
            return $result;
        }

        /**
         * sanitize_callback for passwords - only control characters are removed, any other character may be part of the password.
         */
        public static function sanitizePassword($value): string {
            if (!is_scalar($value)) {
                return '';
            }
            return (string) preg_replace('/[\x00-\x1F\x7F]/', '', (string) $value);
        }

        /**
         * sanitize_callback for options holding a serialized array (internal caches) - keeps the value only if it is one.
         */
        public static function sanitizeSerializedArray($value): string {
            if (!is_string($value) || !is_array(@unserialize($value, ['allowed_classes' => false]))) {
                return '';
            }
            return $value;
        }

        /**
         * Returns the value as a quoted JavaScript string literal that is safe inside a <script> block.
         * Unlike esc_js(), the value reaches the browser unchanged (no HTML entities, no stripped backslashes).
         */
        public static function toJsString($value): string {
            $json = wp_json_encode((string) $value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return ($json === false) ? '""' : $json;
        }

        /**
         * @return postaffiliatepro_Util_CampaignHelper
         */
        protected function getCampaignHelper() {
            if (self::$campaignHelper) {
                return self::$campaignHelper;
            }
            self::$campaignHelper = new postaffiliatepro_Util_CampaignHelper();
            return self::$campaignHelper;
        }

        /**
         * Returns the ID of the PAP affiliate linked to the WordPress user, or '' when the user has no linked affiliate.
         * The link is stored when the signup integration creates the affiliate, or by an administrator in the user profile.
         */
        public static function getLinkedAffiliateId(int $wpUserId): string {
            $affiliateId = get_user_meta($wpUserId, self::AFFILIATE_ID_USER_META, true);
            return is_string($affiliateId) ? $affiliateId : '';
        }

        /**
         * Links the WordPress user to the PAP affiliate; an empty affiliate ID removes the link.
         */
        public static function linkAffiliate(int $wpUserId, string $affiliateId): void {
            if ($affiliateId === '') {
                delete_user_meta($wpUserId, self::AFFILIATE_ID_USER_META);
                return;
            }
            update_user_meta($wpUserId, self::AFFILIATE_ID_USER_META, $affiliateId);
        }

        /**
         * Loads a PAP affiliate by its ID, or returns null when it does not exist.
         */
        protected function loadAffiliateById(string $affiliateId, Pap_Api_Session $session): ?Pap_Api_Affiliate {
            $affiliate = new Pap_Api_Affiliate($session);
            $affiliate->setUserid($affiliateId);
            try {
                $affiliate->load();
            } catch (Exception $e) {
                self::_log('Unable to load affiliate ' . $affiliateId . ': ' . $e->getMessage());
                return null;
            }
            return $affiliate;
        }

        /**
         * Loads the PAP affiliate linked to the WordPress user, or returns null when the user has no linked affiliate
         * or it no longer exists. The affiliate is never looked up by the user's referral ID, username or email,
         * as anyone can register a WordPress account with those values.
         */
        protected function loadLinkedAffiliate(int $wpUserId, Pap_Api_Session $session): ?Pap_Api_Affiliate {
            $affiliateId = self::getLinkedAffiliateId($wpUserId);
            if ($affiliateId === '') {
                self::_log('WordPress user ' . $wpUserId . ' is not linked to any affiliate');
                return null;
            }
            return $this->loadAffiliateById($affiliateId, $session);
        }

        public static function getAccountName() {
            if (get_option(postaffiliatepro::CLICK_TRACKING_ACCOUNT_SETTING_NAME) == '') {
                return postaffiliatepro::DEFAULT_ACCOUNT_NAME;
            }
            return get_option(postaffiliatepro::CLICK_TRACKING_ACCOUNT_SETTING_NAME);
        }

        public function getError() {
            return $this->error;
        }

        protected function getPapVersion() {
            $url = get_option(postaffiliatepro::PAP_URL_SETTING_NAME);
            if ($url == '') {
                return false;
            }

            $result = $this->sendRequest($url.'api/version.php');
            if (!$result ) {
                self::_log('Unable to parse application version number');
            }

            if (isset($result['response']['code']) && $result['response']['code'] !== 200) {
                self::_log('API connection error ('.$result['response']['code'].'): '.$result['response']['message']);
            }

            libxml_use_internal_errors(true);
            $xml = simplexml_load_string($result['body']);
            if (!$xml) {
                $msg = '';
                foreach (libxml_get_errors() as $error) {
                    $msg .= $error->message;
                }
                self::_log('Unable to parse application version number, error: ' . $msg);
                return __('unknown (possibly below 4.5.48.1)', 'postaffiliatepro') . $msg;
            }

            update_option(postaffiliatepro::PAP_VERSION, (string) $xml->applications->pap->versionNumber);
            return (string) $xml->applications->pap->versionNumber;
        }

        protected function getApiSessionUrl() {
            return get_option(postaffiliatepro::PAP_URL_SETTING_NAME) . 'scripts/server.php';
        }

        /**
         * @return Pap_Api_Session
         */
        protected function getApiSession($isFromConfigurationScreen = false) {
            if (self::$session !== null && !$isFromConfigurationScreen) {
                return self::$session;
            }
            $unsuccessfulLogins = get_option(self::UNSUCCESSFUL_LOGIN_COUNT);
            if (!$isFromConfigurationScreen && $this->isLoginLimitExceeded($unsuccessfulLogins)) {
                self::_log('Invalid session counter exceeded. Fix credentials in plugin configuration.');
                return null;
            }
            $session = new Pap_Api_Session($this->getApiSessionUrl());

            // The PAP API raises an E_USER_NOTICE when its version does not correspond to the PAP installation.
            // Capture it only for the duration of the login call and let the login finish; all other errors
            // keep going to the normal PHP error handler.
            $apiNotice = null;
            set_error_handler(function (int $errno, string $errstr) use (&$apiNotice): bool { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- scoped to the login call, captures the PAP API version notice
                $apiNotice = $errstr;
                return true;
            }, E_USER_NOTICE);

            $login = false;
            try {
                $login = $session->login(get_option(postaffiliatepro::PAP_MERCHANT_NAME_SETTING_NAME), get_option(postaffiliatepro::PAP_MERCHANT_PASSWORD_SETTING_NAME));
            } catch(Exception $e) {
                self::_log('API call error: '.$e->getMessage());
            } finally {
                restore_error_handler();
            }

            if ($apiNotice !== null) {
                self::_log('API call notice: '.$apiNotice);
            }

            try {
                if ($login == false) {
                    if (!$isFromConfigurationScreen) {
                        $firstUnsuccessfulLoginTimestamp = get_option(self::FIRST_UNSUCCESSFUL_LOGIN);
                        if ($unsuccessfulLogins == 0 || $firstUnsuccessfulLoginTimestamp == 0 || (time() - $firstUnsuccessfulLoginTimestamp) > self::UNSUCCESSFUL_LOGIN_TIME_LIMIT) {
                            update_option(self::FIRST_UNSUCCESSFUL_LOGIN, time());
                        }
                        update_option(self::UNSUCCESSFUL_LOGIN_COUNT, $unsuccessfulLogins + 1);
                    }
                    $this->error = $session->getMessage();
                    if (strpos($this->error, 'Response decoding failed') !== false) {
                        $this->error = substr($this->error, 0, strpos($this->error, 'Received text')-1);
                    }
                    self::_log(__('Unable to login into PAP installation with given credentials: ', 'postaffiliatepro') . $session->getMessage());
                    self::$session = '0';
                    return null;
                }
                self::_log('Login with API was successful');
                // enable hashing if available
                if (get_option(postaffiliatepro::HASHED_TRACKING_SCRIPT) == '') {
                    $request = new Gpf_Rpc_DataRequest('Pap_Merchants_Tools_IntegrationMethods', 'getHashScriptNameParams', $session);

                    try {
                        $request->sendNow();
                        $data = $request->getData();
                        update_option(postaffiliatepro::HASHED_TRACKING_SCRIPT, $data->getValue('hashTrackingScriptsValue'));
                        self::_log('Hashing will be used, hashed script is '.$data->getValue('hashTrackingScriptsValue'));
                    }
                    catch(Exception $e) {
                        self::_log("API call error for 'getHashScriptNameParams': ".$e->getMessage());
                        update_option(postaffiliatepro::HASHED_TRACKING_SCRIPT, '0');
                    }
                }
            } catch (Gpf_Api_IncompatibleVersionException $e) {
                $this->error = __('Unable to login into PAP installation because of incompatible versions (probably your API file here in WP installation is older than your PAP installation)', 'postaffiliatepro');
                self::_log($this->error);
                return null;
            }
            update_option(self::UNSUCCESSFUL_LOGIN_COUNT, 0);
            update_option(self::FIRST_UNSUCCESSFUL_LOGIN, 0);
            self::$session = $session;
            return $session;
        }
        
        private function isLoginLimitExceeded($unsuccessfulLogins) {
            $firstUnsuccessfulLoginTimestamp = get_option(self::FIRST_UNSUCCESSFUL_LOGIN);
            if ($firstUnsuccessfulLoginTimestamp == 0) {
                return false;
            }
            if ($unsuccessfulLogins > 4 && (time() - $firstUnsuccessfulLoginTimestamp) < self::UNSUCCESSFUL_LOGIN_TIME_LIMIT) {
                return true;
            }
            return false;
        }

        /**
         * Changes the status of the affiliate with the given ID; PAP sends the affiliate the status change email.
         */
        protected function changeAffiliateStatus(string $affiliateId, string $status, Pap_Api_Session $session): bool {
            $request = new Gpf_Rpc_Request('Pap_Merchants_User_AffiliateForm', 'changeStatus', $session);
            $request->addParam('status', $status);
            $request->addParam('ids', new Gpf_Rpc_Array(array($affiliateId)));
            $request->addParam('dontSendNotification', 'N');
            try {
                $request->sendNow();
            } catch (Exception $e) {
                self::_log('Status change of affiliate ' . $affiliateId . ' to ' . $status . ' failed: ' . $e->getMessage());
                return false;
            }

            $response = $request->getStdResponse();
            if ($response->success != 'Y') {
                self::_log('Cannot change status of affiliate ' . $affiliateId . ' to ' . $status . ': ' . $response->errorMessage);
                return false;
            }
            self::_log('Status of affiliate ' . $affiliateId . ' changed to ' . $status);
            return true;
        }

        public function changeOrderStatus($orderId, $status) {
            self::_log('Changing commission status for order ' . $orderId . ' to ' . $status);
            $session = $this->getApiSession();
            if ($session === null || $session === '0') {
                self::_log('We have no session to PAP installation! Transaction status change failed.');
                return false;
            }
            if (method_exists('Pap_Api_Transaction', 'approveByOrderId')) {
                $transaction = new Pap_Api_Transaction($session);
                $transaction->setOrderId($orderId);
                if ($status === 'A') { // for approval
                    $transaction->approveByOrderId();
                    return true;
                }
                if ($status === 'D') { // for declining
                    $transaction->declineByOrderId();
                    return true;
                }
                self::_log('Status change failed, status ' . $status . ' is not supported.');
                return false;
            }
            $ids = $this->getTransactionIDsByOrderID($orderId, $session, $status);
            if (empty($ids)) {
                self::_log('No existing transactions found for order ID ' .$orderId . '. Since your API version is old (you can update it), we cannot change status of unprocessed transactions with it. Ending.');
                return false;
            }
            $request = new Gpf_Rpc_FormRequest('Pap_Merchants_Transaction_TransactionsForm', 'changeStatus', $session);
            $request->addParam('ids', new Gpf_Rpc_Array($ids));
            $request->addParam('status', $status);
            try {
                $request->sendNow();
                self::_log('Status of transactions with IDs: "' . implode(', ', $ids) . '" have been changed to ' . $status);
            } catch (Exception $e) {
                self::_log('Status change failed with error: ' . $e->getMessage());
                return false;
            }
            return true;
        }

    public function getTransactionIDsByOrderID($orderId, $session, $status, $limit = 100) {
            $ids = array();
            if (($orderId == '') || $orderId == null) {
                return $ids;
            }
            $request = new Pap_Api_TransactionsGrid($session);
            $request->addFilter('orderid', Gpf_Data_Filter::LIKE, $orderId . '(%');
            $request->setLimit(0, $limit);
            if ($status === 'A') {
                $request->addFilter('rstatus', '=', 'P'); // load only pending for approval
            }
            if ($status === 'P') {
                $request->addFilter('rstatus', '=', 'A'); // load only approved to change to pending (this should not ever happen)
            }
            if ($limit === 1) {
                $request->addParam('sort_col', 'dateinserted');
                $request->addParam('sort_asc', 'false');
                $request->addFilter('rstatus', 'IN', $status);
            }

            try {
                $request->sendNow();
                $grid = $request->getGrid();
                $recordset = $grid->getRecordset();

                if ($recordset->getSize() == 0) {
                    return $ids;
                }

                if ($limit == 1) {
                    // load the transaction and use it's 'dateinserted' to filter all commissions of that
                    // day for the orderID - this way we will load also tier commission of subscription
                    foreach ($recordset as $rec) {
                        $dateinserted = $rec->get('dateinserted');
                    }
                    $request2 = new Pap_Api_TransactionsGrid($session);
                    $request2->addFilter('orderid', Gpf_Data_Filter::LIKE, $orderId . '(%');
                    $request2->addFilter('dateinserted', Gpf_Data_Filter::EQUALS, $dateinserted);
                    $request2->sendNow();
                    $grid = $request2->getGrid();
                    $recordset = $grid->getRecordset();
                }

                foreach ($recordset as $rec) {
                    $ids[] = $rec->get('id');
                }
            } catch (Exception $e) {
                self::_log('A problem occurred while loading transactions with API: ' . $e->getMessage());
            }
            return $ids;
        }

        public function loadTransactionsByOrderID($orderId, $session, $status = 'A') {
            if (($orderId == '') || $orderId == null) {
                return null;
            }
            $request = new Pap_Api_TransactionsGrid($session);
            $request->addFilter('orderid', Gpf_Data_Filter::LIKE, $orderId . '(%');
            $request->addParam('columns', new Gpf_Rpc_Array(array(array('id'), array('transid'), array('orderid'), array('commission'),  array('userid'))));
            $request->sendNow();
            $grid = $request->getGrid();
            return $grid->getRecordset();
        }

        public function fireRecurringCommissions($session, $orderId, $total = false, $currency = false) {
            $recurringCommission = new Pap_Api_RecurringCommission($session);
            $recurringCommission->setOrderId($orderId);
            if ($total !== false) {
                $recurringCommission->setTotalCost($total);
            }
            if ($currency) {
                $recurringCommission->setCurrency($currency);
            }
            try {
                $recurringCommission->createCommissions();
            } catch (Exception $e) {
                self::_log('Can not process recurring commission: ' . $e->getMessage());
                return false;
            }
            return true;
        }

        public function isPluginSet() {
            return (get_option(postaffiliatepro::PAP_MERCHANT_NAME_SETTING_NAME) != '' && get_option(postaffiliatepro::PAP_MERCHANT_PASSWORD_SETTING_NAME) != '');
        }

        protected function getImgUrl() {
            return plugins_url() . self::URL_SEPARATOR . PAP_PLUGIN_NAME . self::URL_SEPARATOR . self::IMG_PATH;
        }

        protected static function getCssUrl() {
            return plugins_url() . self::URL_SEPARATOR . PAP_PLUGIN_NAME . self::URL_SEPARATOR . self::CSS_PATH;
        }

        public static function sendRequest($url, $query = null) {
            if (is_array($query)) {
                $query = http_build_query($query);
            }
            $destination = $url . '?' . $query;
            self::_log("Calling URL $destination");
            $response = wp_safe_remote_get($destination, [
                'timeout' => 10,
                'sslverify' => true
            ]);

            if (is_wp_error($response)) {
                self::_log($response->get_error_message());
                return false;
            }

            return $response;
        }
    }
}