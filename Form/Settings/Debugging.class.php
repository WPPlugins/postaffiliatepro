<?php
if (!defined('ABSPATH')) exit;

class postaffiliatepro_Form_Settings_Debugging extends postaffiliatepro_Form_Base {
    const DEBUGGING_CONFIG_PAGE = 'debugging-config-page';
    const DEBUGGING_ENABLED = 'debugging-enabled';
    const LOG_FILE_NAME_SETTING = 'pap-debug-log-file';
    const LOG_DIR = 'postaffiliatepro-logs';
    // log location used up to version 1.29.5, publicly reachable on servers ignoring .htaccess
    const LEGACY_DEBUG_FILE = '/postaffiliatepro/log.txt';
    const LEGACY_HTACCESS_FILE = '/postaffiliatepro/.htaccess';

    public function __construct() {
        parent::__construct(self::DEBUGGING_CONFIG_PAGE, 'options.php');
    }

    public function initSettings() {
        register_setting(self::DEBUGGING_CONFIG_PAGE, self::DEBUGGING_ENABLED, ['sanitize_callback' => ['postaffiliatepro_Base', 'sanitizeCheckbox']]);
    }

    protected function getTemplateFile() {
        return WP_PLUGIN_DIR . '/postaffiliatepro/Template/Debugging.xtpl';
    }

    /**
     * Returns the absolute path of the debug log in the uploads directory. The file name contains a random part,
     * so its URL cannot be guessed on any web server; .htaccess and index.php only add protection where supported.
     *
     * @param bool $create create the directory, its protection files and the file name when missing
     */
    public static function getLogFile(bool $create = false): ?string {
        $uploads = wp_upload_dir(null, false);
        if (!empty($uploads['error']) || empty($uploads['basedir'])) {
            return null;
        }
        $dir = trailingslashit($uploads['basedir']) . self::LOG_DIR;

        $fileName = get_option(self::LOG_FILE_NAME_SETTING);
        if (!is_string($fileName) || !preg_match('/^log-[a-f0-9]{32}\.txt$/', $fileName)) {
            if (!$create) {
                return null;
            }
            $fileName = 'log-' . bin2hex(random_bytes(16)) . '.txt';
            update_option(self::LOG_FILE_NAME_SETTING, $fileName, false);
        }

        if ($create && !self::prepareLogDir($dir)) {
            return null;
        }
        return $dir . '/' . $fileName;
    }

    private static function prepareLogDir(string $dir): bool {
        $filesystem = self::getFilesystem();
        if ($filesystem === null || !wp_mkdir_p($dir)) {
            return false;
        }
        if (!$filesystem->exists($dir . '/index.php')) {
            $filesystem->put_contents($dir . '/index.php', "<?php\n// Silence is golden.\n", FS_CHMOD_FILE);
        }
        if (!$filesystem->exists($dir . '/.htaccess')) {
            $content = "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n";
            $content .= "<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n";
            $filesystem->put_contents($dir . '/.htaccess', $content, FS_CHMOD_FILE);
        }
        return true;
    }

    /**
     * Deletes the debug log and forgets its name, so a new random name is used next time debugging is enabled.
     */
    public static function deleteLogFile(): void {
        $logFile = self::getLogFile();
        $filesystem = self::getFilesystem();
        if ($logFile !== null && $filesystem !== null) {
            if ($filesystem->exists($logFile)) {
                $filesystem->delete($logFile);
            }
        }
        delete_option(self::LOG_FILE_NAME_SETTING);
    }

    /**
     * Removes the debug log location used up to version 1.29.5 (called once from the 1.29.6 update step).
     */
    public static function deleteLegacyLogFiles(): void {
        $legacyLog = WP_PLUGIN_DIR . self::LEGACY_DEBUG_FILE;
        $legacyHtaccess = WP_PLUGIN_DIR . self::LEGACY_HTACCESS_FILE;
        if (!file_exists($legacyLog) && !file_exists($legacyHtaccess)) {
            return;
        }
        $filesystem = self::getFilesystem();
        if ($filesystem === null) {
            return;
        }
        foreach ([$legacyLog, $legacyHtaccess] as $file) {
            if ($filesystem->exists($file)) {
                $filesystem->delete($file);
            }
        }
        delete_option(self::LEGACY_DEBUG_FILE); // setting registered under the file path up to version 1.29.5
    }

    public static function getFilesystem(): ?WP_Filesystem_Base {
        global $wp_filesystem;
        if (empty($wp_filesystem)) {
            require_once ABSPATH . '/wp-admin/includes/file.php';
            WP_Filesystem();
        }
        return ($wp_filesystem instanceof WP_Filesystem_Base) ? $wp_filesystem : null;
    }

    protected function initForm() {
        $logFile = null;
        if (get_option(self::DEBUGGING_ENABLED) === 'true') {
            $logFile = self::getLogFile();
        } else {
            self::deleteLogFile();
        }

        $html = '<div>'.__('No debug file exists.', 'postaffiliatepro').'</div>';
        $filesystem = self::getFilesystem();
        if ($logFile !== null && $filesystem !== null && $filesystem->exists($logFile)) {
            $logs = $filesystem->get_contents($logFile);
            $html = '<h3>'.__('Debug file', 'postaffiliatepro').'</h3><textarea readonly rows="20" style="width: 100%;font-family: monospace;">'. esc_textarea($logs).'</textarea>';
        }
        $this->addHtml('debug_info', $html);
        $this->addCheckbox(self::DEBUGGING_ENABLED);
        $this->addSubmit();
    }

    public function addPrimaryConfigMenu() {
        add_submenu_page('pap-top-level-options-handle', __('Debugging', 'postaffiliatepro'), __('Debugging', 'postaffiliatepro'), 'manage_options', 'pap-debugging-page', array($this, 'printDebuggingPage'));
    }

    public function printDebuggingPage() {
        $this->render();
    }
}

$postaffiliatepro_SubmenuPriority = 95;
$postaffiliatepro_Debugging = new postaffiliatepro_Form_Settings_Debugging();
add_action('admin_init', array(
    $postaffiliatepro_Debugging,
    'initSettings'
), 99);
add_action('admin_menu', array(
    $postaffiliatepro_Debugging,
    'addPrimaryConfigMenu'
), $postaffiliatepro_SubmenuPriority);