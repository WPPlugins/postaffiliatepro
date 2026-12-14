<?php
if (!defined('ABSPATH')) exit;

/**
 * Lets an administrator link a WordPress user to their PAP affiliate in the user profile.
 * Only linked users get an affiliate panel login link and affiliate data in the shortcodes.
 */
class postaffiliatepro_Util_AffiliateLink extends postaffiliatepro_Base {
    const FIELD_NAME = 'postaffiliatepro_affiliate_id';

    public function renderProfileField(WP_User $user): void {
        if (!current_user_can('manage_options')) {
            return;
        }
        $affiliateId = self::getLinkedAffiliateId($user->ID);
        ?>
        <h2><?php esc_html_e('Post Affiliate Pro', 'postaffiliatepro'); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th><label for="<?php echo esc_attr(self::FIELD_NAME); ?>"><?php esc_html_e('Affiliate ID', 'postaffiliatepro'); ?></label></th>
                <td>
                    <input type="text" name="<?php echo esc_attr(self::FIELD_NAME); ?>" id="<?php echo esc_attr(self::FIELD_NAME); ?>" value="<?php echo esc_attr($affiliateId); ?>" class="regular-text" />
                    <?php echo $this->getLinkedAffiliateNote($affiliateId); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped values ?>
                    <p class="description"><?php esc_html_e('ID of this user\'s affiliate in Post Affiliate Pro. Only a linked user gets the affiliate panel login link and their affiliate data in the [affiliate] and [parent] shortcodes. Affiliates created by the signup integration are linked automatically. Leave empty to remove the link.', 'postaffiliatepro'); ?></p>
                </td>
            </tr>
        </table>
        <?php
    }

    private function getLinkedAffiliateNote(string $affiliateId): string {
        if ($affiliateId === '') {
            return '';
        }
        $session = $this->getApiSession();
        if ($session === null || $session === '0') {
            return '';
        }
        $affiliate = $this->loadAffiliateById($affiliateId, $session);
        if ($affiliate === null) {
            return '<p class="description">' . esc_html__('This affiliate was not found in Post Affiliate Pro.', 'postaffiliatepro') . '</p>';
        }
        $name = trim($affiliate->getFirstname() . ' ' . $affiliate->getLastname());
        /* translators: 1: affiliate name, 2: affiliate username */
        return '<p class="description">' . esc_html(sprintf(__('Linked affiliate: %1$s (%2$s)', 'postaffiliatepro'), $name, $affiliate->getUsername())) . '</p>';
    }

    /**
     * Returns the submitted affiliate ID, or null when the request is not a valid profile form submission
     * by a user who may change the link.
     */
    private function getSubmittedAffiliateId(int $wpUserId): ?string {
        if (!current_user_can('manage_options') || !isset($_POST[self::FIELD_NAME], $_POST['_wpnonce'])) {
            return null;
        }
        if (!wp_verify_nonce(sanitize_key(wp_unslash($_POST['_wpnonce'])), 'update-user_' . $wpUserId)) {
            return null;
        }
        return trim(sanitize_text_field(wp_unslash($_POST[self::FIELD_NAME])));
    }

    /**
     * user_profile_update_errors: the profile is not saved when the affiliate ID is not valid.
     */
    public function validateProfileField(WP_Error $errors, bool $update, $user): void {
        if (!$update || empty($user->ID)) {
            return;
        }
        $wpUserId = (int) $user->ID;
        $affiliateId = $this->getSubmittedAffiliateId($wpUserId);
        if ($affiliateId === null || $affiliateId === '' || $affiliateId === self::getLinkedAffiliateId($wpUserId)) {
            return;
        }

        $linkedUsers = get_users([
            'meta_key' => self::AFFILIATE_ID_USER_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- runs only when an administrator saves a profile
            'meta_value' => $affiliateId, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- runs only when an administrator saves a profile
            'exclude' => [$wpUserId],
            'fields' => ['user_login'],
            'number' => 1,
        ]);
        if (!empty($linkedUsers)) {
            /* translators: %s: WordPress username */
            $errors->add('postaffiliatepro_affiliate_id', esc_html(sprintf(__('Affiliate ID is already linked to the user %s.', 'postaffiliatepro'), $linkedUsers[0]->user_login)));
            return;
        }

        $session = $this->getApiSession();
        if ($session === null || $session === '0') {
            $errors->add('postaffiliatepro_affiliate_id', esc_html__('Unable to connect to Post Affiliate Pro to check the affiliate ID.', 'postaffiliatepro'));
            return;
        }
        if ($this->loadAffiliateById($affiliateId, $session) === null) {
            $errors->add('postaffiliatepro_affiliate_id', esc_html__('Affiliate ID was not found in Post Affiliate Pro.', 'postaffiliatepro'));
        }
    }

    /**
     * profile_update: runs only after validateProfileField() passed, before the profile is synced to PAP.
     */
    public function saveProfileField(int $wpUserId): void {
        $affiliateId = $this->getSubmittedAffiliateId($wpUserId);
        if ($affiliateId === null || $affiliateId === self::getLinkedAffiliateId($wpUserId)) {
            return;
        }
        self::linkAffiliate($wpUserId, $affiliateId);
        self::_log('WordPress user ' . $wpUserId . ' linked to affiliate "' . $affiliateId . '" by user ' . get_current_user_id());
    }
}

$postaffiliatepro_AffiliateLink = new postaffiliatepro_Util_AffiliateLink();
add_action('show_user_profile', array($postaffiliatepro_AffiliateLink, 'renderProfileField'));
add_action('edit_user_profile', array($postaffiliatepro_AffiliateLink, 'renderProfileField'));
add_action('user_profile_update_errors', array($postaffiliatepro_AffiliateLink, 'validateProfileField'), 10, 3);
add_action('profile_update', array($postaffiliatepro_AffiliateLink, 'saveProfileField'), 5);
