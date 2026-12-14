<?php
defined('ABSPATH') || exit;

class postaffiliatepro_Widget_TopAffiliates extends postaffiliatepro_Base {
    private $title = '';
    private $refresh_minutes = 10;
    private $order_by = '';
    private $order_asc = false;
    private $limit = 5;
    private $row_template = '{$firstname} {$lastname} ({$userid}): clicks: {$clicksRaw}; sales: {$salesCount}; commissions: {$commissions} [parent: {$parentuserid}]';

    public function __construct($attributes) {
        $this->title = isset($attributes['title']) ? sanitize_text_field($attributes['title']) : __('Top Affiliates', 'postaffiliatepro');
        $this->refresh_minutes = isset($attributes['refreshInterval']) ? absint($attributes['refreshInterval']) : $this->refresh_minutes;
        $this->order_by = isset($attributes['orderBy']) ? sanitize_key($attributes['orderBy']) : postaffiliatepro_Util_TopAffiliatesHelper::COL_SALES_COUNT;
        $this->order_asc = isset($attributes['orderAsc']) ? (bool) $attributes['orderAsc'] : $this->order_asc;
        $this->limit = isset($attributes['limit']) ? absint($attributes['limit']) : $this->limit;
        $this->row_template = isset($attributes['rowTemplate']) ? wp_kses_post($attributes['rowTemplate']): $this->row_template;
    }

    private function getCacheKey() {
        return 'pap_top_affiliates_' . md5($this->order_by . $this->order_asc . $this->limit);
    }

    public function doRender() {
        $cacheKey = $this->getCacheKey();
        $affiliates = get_transient($cacheKey);

        if ($affiliates === false) {
            postaffiliatepro_Base::_log('No affiliates cached for widget, loading');
            if (!class_exists('postaffiliatepro_Util_TopAffiliatesHelper')) {
                return;
            }
            $helper = new postaffiliatepro_Util_TopAffiliatesHelper();
            $affiliates = $helper->getTopAffiliatesList($this->order_by, $this->order_asc, $this->limit);

            if (empty($affiliates)) {
                return;
            }

            set_transient($cacheKey, $affiliates, $this->refresh_minutes * MINUTE_IN_SECONDS);
        }

        $variables = array(
            'firstname',
            'lastname',
            'userid',
            'parentuserid',
            postaffiliatepro_Util_TopAffiliatesHelper::COL_RAW_CLICKS,
            postaffiliatepro_Util_TopAffiliatesHelper::COL_SALES_COUNT,
            postaffiliatepro_Util_TopAffiliatesHelper::COL_COMMISSIONS
        );
        for ($i = 1; $i <= 25; $i++) {
            $variables[] = "data$i";
        }

        $wrapperAttributes = get_block_wrapper_attributes(array('class' => 'wp-block-postaffiliatepro-top-affiliates'));
        $result = "<div $wrapperAttributes>\n";
        $result .= '<h2 class="wp-block-postaffiliatepro-top-affiliates__title">'.esc_html($this->title)."</h2>\n";
        $result .= '<ol class="wp-block-postaffiliatepro-top-affiliates__list">';
        foreach ($affiliates as $row) {
            $result .= '<li class="wp-block-postaffiliatepro-top-affiliates__item">'
                .$this->fillRowTemplate($row, $this->row_template, $variables)."</li>\n";
        }
        $result .= '</ol></div>';
        echo wp_kses_post($result);
    }

    /**
     * Fill template variables for a single affiliate row.
     *
     * @param object $row      Row object exposing a ->get( $key ) method.
     */
    private function fillRowTemplate($row, string $template, array $variables): string {
        foreach ($variables as $variable) {
            $value = htmlspecialchars((string) $row->get($variable), ENT_QUOTES, 'UTF-8');
            if ($variable === postaffiliatepro_Util_TopAffiliatesHelper::COL_COMMISSIONS) {
                $value = number_format((float) $value, 2);
            }
            $template = preg_replace('/\{\$' . preg_quote($variable, '/') . '\}/i', $value, $template);
        }
        // Backward-compatibility alias: {$clicksAll} → COL_RAW_CLICKS value.
        $template = str_replace(
            '{$clicksAll}',
            htmlspecialchars((string) $row->get(postaffiliatepro_Util_TopAffiliatesHelper::COL_RAW_CLICKS), ENT_QUOTES, 'UTF-8'),
            $template
        );
        return $template;
    }
}

if (isset($attributes)) {
    $postaffiliatepro_WidgetTopAffiliates = new postaffiliatepro_Widget_TopAffiliates($attributes);
    $postaffiliatepro_WidgetTopAffiliates->doRender();
}