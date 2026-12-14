<?php
class postaffiliatepro_Shortcode_Cache {
    private function getCache() {
        return unserialize(get_option(postaffiliatepro_Shortcode_Affiliate::AFFILAITE_SHORTCODE_CACHE));
    }

    public function update($username, $sessionid) {
        $cache = $this->getCache();
        $cache[$username] = array('sessionid' => $sessionid, 'created' => time());
        update_option(postaffiliatepro_Shortcode_Affiliate::AFFILAITE_SHORTCODE_CACHE, serialize($cache));
    }

    public function getSessionId($username) {
        $cache = $this->getCache();
        if ($cache == null) {
            return null;
        }
        if (array_key_exists($username, $cache) && (time() - $cache[$username]['created'] < 120)) {
            return $cache[$username]['sessionid'];
        }
        return null;
    }
}