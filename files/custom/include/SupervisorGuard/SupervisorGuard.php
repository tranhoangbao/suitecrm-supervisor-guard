<?php
/**
 * Supervisor Guard for SuiteCRM 7
 *
 * A "Supervisor" is a SuiteCRM administrator (is_admin = 1) who is also a
 * member of the "Supervisor" ACL role. Supervisors keep admin rights for
 * users, roles and system settings, but:
 *   - technical administration tools are hidden from the Admin page and
 *     blocked by URL (HTTP 403);
 *   - they cannot create, edit, delete or reset passwords of administrators;
 *   - they cannot remove anybody from the Supervisor role.
 *
 * The role name can be changed in config_override.php:
 *   $sugar_config['supervisor_role_name'] = 'My role';
 * To identify supervisors differently (custom field, user name...), change
 * isSupervisorId().
 *
 * User-facing texts live in the application language files
 * (LBL_SG_* keys); English fallbacks are in self::$defaultStrings.
 *
 * @license AGPL-3.0-or-later
 */
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

class SupervisorGuard
{
    /* ================================================================
     *  Configuration
     * ================================================================ */

    /** Admin page groups hidden entirely (group title label in adminpaneldefs.php). */
    public static $hiddenGroups = [
        'LBL_ADMIN_TOOLS_TITLE', // Admin Tools: Repair, Backups, Diagnostic, Import, Module Loader, Upgrade Wizard
        'LBL_STUDIO_TITLE',      // Developer Tools: Studio, iFrames, Rename Tabs, Module Builder, Dropdown Editor, Workflow
        'LBL_MODULE_ADMIN',      // Module Settings: Activity Streams, Business Hours, AOP, Calendar Sync, Group Tabs, Connectors, Tabs & Subpanels, History Subpanel, Releases, AOS
        'LBL_EMAIL_TITLE',       // Email: Email Settings, Campaign Email, Inbound/Outbound mailboxes, External OAuth, Email Queue
    ];

    /** Single Admin page items hidden in the remaining groups (keys of $admin_option_defs). */
    public static $hiddenItems = [
        'scheduler',            // Schedulers
        'connector_settings',   // Connectors
        'configure_group_tabs', // uses the Studio wizard
        'elastic_search',       // Elasticsearch
        'oauth2_clients',       // OAuth2 Clients & Tokens (API)
        'oauth_keys',           // OAuth Keys (API)
    ];

    /** Modules blocked entirely for supervisors. */
    public static $blockedModules = [
        'ModuleBuilder', 'Studio', 'UpgradeWizard', 'Schedulers', 'SchedulersJobs',
        'Connectors', 'iFrames', 'OAuth2Clients', 'OAuth2Tokens', 'OAuthKeys', 'OAuthTokens',
        'EmailMan', 'ExternalOAuthProvider', 'Releases',
    ];

    /** Specific actions blocked in other modules (module => action regex). */
    public static $blockedModuleActions = [
        'SugarFeed'               => '/^AdminSettings$/i',
        'Configurator'            => '/^historyContactsEmails$/i',
        // Only the admin list pages; users can still set up their personal mail accounts.
        'InboundEmail'            => '/^index$/i',
        'OutboundEmailAccounts'   => '/^index$/i',
        'ExternalOAuthConnection' => '/^index$/i',
    ];

    /** Administration module actions blocked for supervisors. */
    public static $blockedAdminActionRegex =
        '/^(Upgrade|UpgradeWizard|UpgradeAccess|Backups?|Diagnostic|Repair|Rebuild|QuickRepair|callRebuild|ExpandDatabase|ElasticSearch|RepairXSS|DisplayWarnings|UnifiedSearchAdvanced|BusinessHours|AOPAdmin|AOSAdmin|CalendarSyncSettings|ConfigureTabs|SaveTabs)/i';

    /** Value used by the "Supervisor" option of the User Type dropdown. */
    const SUPERVISOR_TYPE_KEY = 'SGT_Supervisor';

    /** English fallbacks, used when the language extension is not loaded. */
    public static $defaultStrings = [
        'LBL_SG_ACCESS_DENIED'      => 'Access denied',
        'LBL_SG_DENY_TOOLS'         => 'Supervisor accounts cannot use this technical administration tool.',
        'LBL_SG_DENY_ADMIN_URL'     => 'Supervisors cannot edit, change the password of, or delete administrator accounts.',
        'LBL_SG_DENY_EDIT_ADMIN'    => 'Supervisors cannot edit administrator accounts.',
        'LBL_SG_DENY_GRANT_ADMIN'   => 'Supervisors cannot create administrators or grant administrator rights.',
        'LBL_SG_DENY_DELETE_ADMIN'  => 'Supervisors cannot delete administrator accounts, including their own.',
        'LBL_SG_DENY_EDIT_ROLE'     => 'Supervisors cannot modify the "%s" role.',
        'LBL_SG_DENY_DELETE_ROLE'   => 'Supervisors cannot delete the "%s" role.',
        'LBL_SG_DENY_REMOVE_ROLE'   => 'Supervisors cannot remove users from the "%s" role.',
        'LBL_SG_BACK'               => 'Back',
        'LBL_SG_ADMIN_HOME'         => 'Back to Administration',
        'LBL_SG_USER_TYPE'          => 'Supervisor',
        'LBL_SG_USER_TYPE_DESC'     => 'Restricted administrator: has admin rights but cannot use technical tools (Studio, Repair, Module Loader...) or modify administrator accounts.',
        'LBL_SG_ROLE_DESC'          => 'Marks restricted administrators (Supervisor Guard).',
    ];

    /* ================================================================
     *  Helpers
     * ================================================================ */

    private static $cache = [];
    private static $adminCache = [];
    private static $langStrings = null;
    /** null = form did not send a user type; 1 = Supervisor chosen; 0 = Administrator / Regular user chosen. */
    private static $requestedSupervisorFlag = null;

    /** Translated text for a LBL_SG_* key; extra arguments are passed to sprintf(). */
    public static function t($key, ...$args)
    {
        $text = null;
        if (isset($GLOBALS['app_strings'][$key])) {
            $text = $GLOBALS['app_strings'][$key];
        } else {
            if (self::$langStrings === null) {
                self::$langStrings = [];
                $lang = $_SESSION['authenticated_user_language']
                    ?? $GLOBALS['current_language']
                    ?? $GLOBALS['sugar_config']['default_language']
                    ?? 'en_us';
                if (function_exists('return_application_language')) {
                    try {
                        $strings = return_application_language($lang);
                        if (is_array($strings)) {
                            self::$langStrings = $strings;
                        }
                    } catch (\Throwable $e) {
                        // fall back to English
                    }
                }
            }
            $text = self::$langStrings[$key] ?? self::$defaultStrings[$key] ?? $key;
        }
        return $args ? vsprintf($text, $args) : $text;
    }

    public static function supervisorRoleName()
    {
        return !empty($GLOBALS['sugar_config']['supervisor_role_name'])
            ? $GLOBALS['sugar_config']['supervisor_role_name'] : 'Supervisor';
    }

    /** Is this user an administrator with the Supervisor role? */
    public static function isSupervisorId($userId)
    {
        if (empty($userId)) {
            return false;
        }
        if (isset(self::$cache[$userId])) {
            return self::$cache[$userId];
        }
        $db = DBManagerFactory::getInstance();
        $sql = "SELECT u.id FROM users u
                  JOIN acl_roles_users aru ON aru.user_id = u.id AND aru.deleted = 0
                  JOIN acl_roles r ON r.id = aru.role_id AND r.deleted = 0
                 WHERE u.id = " . $db->quoted($userId) . "
                   AND u.deleted = 0 AND u.is_admin = 1
                   AND r.name = " . $db->quoted(self::supervisorRoleName());
        $row = $db->fetchOne($sql);

        return self::$cache[$userId] = !empty($row);
    }

    public static function isSupervisor($user)
    {
        return !empty($user) && !empty($user->id) && self::isSupervisorId($user->id);
    }

    /** Is this user an administrator? Read from the database, not from a bean. */
    public static function isAdminId($userId)
    {
        if (empty($userId)) {
            return false;
        }
        if (!isset(self::$adminCache[$userId])) {
            $db = DBManagerFactory::getInstance();
            $v = $db->getOne('SELECT is_admin FROM users WHERE deleted = 0 AND id = ' . $db->quoted($userId));
            self::$adminCache[$userId] = !empty($v);
        }
        return self::$adminCache[$userId];
    }

    public static function isSupervisorRoleId($roleId)
    {
        if (empty($roleId)) {
            return false;
        }
        $db = DBManagerFactory::getInstance();
        $name = $db->getOne('SELECT name FROM acl_roles WHERE id = ' . $db->quoted($roleId));
        return $name === self::supervisorRoleName();
    }

    private static function currentSupervisorId()
    {
        $id = '';
        if (!empty($GLOBALS['current_user']->id)) {
            $id = $GLOBALS['current_user']->id;
        } elseif (!empty($_SESSION['authenticated_user_id'])) {
            $id = $_SESSION['authenticated_user_id'];
        }
        return ($id && self::isSupervisorId($id)) ? $id : '';
    }

    /** Stop the request with HTTP 403 and a short message. */
    public static function deny($message, $logDetail = '')
    {
        $uid = $_SESSION['authenticated_user_id'] ?? '?';
        if (!empty($GLOBALS['log'])) {
            $GLOBALS['log']->security("SupervisorGuard: blocked user $uid - $logDetail");
        }
        $isAjax = !empty($_REQUEST['to_pdf']) || !empty($_REQUEST['sugar_body_only'])
            || (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || (($_REQUEST['action'] ?? '') === 'saveHTMLField');
        if (!headers_sent()) {
            http_response_code(403);
        }
        $h = function ($s) {
            return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        };
        if ($isAjax) {
            echo self::t('LBL_SG_ACCESS_DENIED') . ': ' . $message;
        } else {
            echo '<!DOCTYPE html><meta charset="utf-8"><title>' . $h(self::t('LBL_SG_ACCESS_DENIED')) . '</title>'
               . '<div style="font-family:sans-serif;max-width:560px;margin:80px auto;text-align:center">'
               . '<h2>' . $h(self::t('LBL_SG_ACCESS_DENIED')) . '</h2>'
               . '<p>' . $h($message) . '</p>'
               . '<p><a href="javascript:history.back()">' . $h(self::t('LBL_SG_BACK')) . '</a> · '
               . '<a href="index.php?module=Administration&action=index">' . $h(self::t('LBL_SG_ADMIN_HOME')) . '</a></p></div>';
        }
        exit;
    }

    /* ================================================================
     *  1) Admin page filter — called from the Administration extension
     * ================================================================ */

    public static function filterAdminPanel(array $groups)
    {
        foreach ($groups as $g => $group) {
            if (in_array($group[0] ?? '', self::$hiddenGroups, true)) {
                unset($groups[$g]);
                continue;
            }
            if (empty($group[3]) || !is_array($group[3])) {
                continue;
            }
            foreach ($group[3] as $section => $items) {
                if (!is_array($items)) {
                    continue;
                }
                foreach ($items as $key => $item) {
                    if (in_array($key, self::$hiddenItems, true)) {
                        unset($groups[$g][3][$section][$key]);
                    }
                }
                if (empty($groups[$g][3][$section])) {
                    unset($groups[$g][3][$section]);
                }
            }
            if (empty($groups[$g][3])) {
                unset($groups[$g]);
            }
        }
        return $groups;
    }

    /* ================================================================
     *  2) URL guard — application hook after_session_start
     * ================================================================ */

    public function guard($event, $arguments)
    {
        if (empty($_SESSION['authenticated_user_id'])) {
            return;
        }
        $selfId = $_SESSION['authenticated_user_id'];
        $actorIsSupervisor = self::isSupervisorId($selfId);
        $module = $_REQUEST['module'] ?? '';
        $action = $_REQUEST['action'] ?? '';

        // "Supervisor" user type: turn it into Administrator before Users/Save runs.
        if ($module === 'Users' && $action === 'Save' && !empty($_POST['sgt_usertype_form'])) {
            if (($_POST['UserType'] ?? '') === self::SUPERVISOR_TYPE_KEY) {
                $_POST['UserType'] = $_REQUEST['UserType'] = 'Administrator';
                self::$requestedSupervisorFlag = 1;
            } elseif (in_array($_POST['UserType'] ?? '', ['Administrator', 'RegularUser'], true)) {
                self::$requestedSupervisorFlag = 0;
            }
        }

        if (!$actorIsSupervisor) {
            return;
        }

        // Technical tools
        if (in_array($module, self::$blockedModules, true)
            || ($module === 'Administration' && preg_match(self::$blockedAdminActionRegex, $action))
            || ($module === 'Import' && ($_REQUEST['import_module'] ?? '') === 'Administration')
            || (isset(self::$blockedModuleActions[$module]) && preg_match(self::$blockedModuleActions[$module], $action))) {
            self::deny(self::t('LBL_SG_DENY_TOOLS'), "module=$module action=$action");
        }

        // Write actions on other administrator accounts
        if (in_array($module, ['Users', 'Employees'], true)
            && preg_match('/^(EditView|Save|GeneratePassword|ChangePassword|Delete|SetTimezone|Wizard|SaveTimezone|resetPreferences|reassignUserRecords)$/i', $action)) {
            $ids = [];
            foreach (['record', 'userId', 'user_id', 'uid'] as $k) {
                if (!empty($_REQUEST[$k]) && is_string($_REQUEST[$k])) {
                    $ids = array_merge($ids, explode(',', $_REQUEST[$k]));
                }
            }
            foreach ($ids as $id) {
                $id = trim($id);
                if ($id !== '' && $id !== $selfId && self::isAdminId($id)) {
                    self::deny(self::t('LBL_SG_DENY_ADMIN_URL'), "module=$module action=$action record=$id");
                }
            }
        }
    }

    /* ================================================================
     *  3) Users / Employees — before_save, before_delete
     * ================================================================ */

    public function userBeforeSave($bean, $event, $arguments)
    {
        $selfId = self::currentSupervisorId();
        if (!$selfId) {
            return;
        }
        $isNew = empty($bean->id) || !empty($bean->new_with_id) || empty($bean->fetched_row);
        $wasAdmin = !$isNew && self::isAdminId($bean->id);
        $willBeAdmin = !empty($bean->is_admin) && $bean->is_admin !== '0';

        if ($bean->id === $selfId) {
            return; // editing their own profile is allowed
        }
        if ($wasAdmin) {
            self::deny(self::t('LBL_SG_DENY_EDIT_ADMIN'), 'edit admin record=' . $bean->id);
        }
        if ($willBeAdmin) {
            self::deny(self::t('LBL_SG_DENY_GRANT_ADMIN'), 'grant admin record=' . ($bean->id ?: 'new'));
        }
    }

    public function userBeforeDelete($bean, $event, $arguments)
    {
        $selfId = self::currentSupervisorId();
        if (!$selfId) {
            return;
        }
        if ($bean->id === $selfId || self::isAdminId($bean->id)) {
            self::deny(self::t('LBL_SG_DENY_DELETE_ADMIN'), 'delete admin record=' . $bean->id);
        }
    }

    /* ================================================================
     *  4) Protect the Supervisor role
     * ================================================================ */

    public function roleBeforeSave($bean, $event, $arguments)
    {
        if (!self::currentSupervisorId()) {
            return;
        }
        $oldName = $bean->fetched_row['name'] ?? '';
        $role = self::supervisorRoleName();
        if ($oldName === $role || $bean->name === $role) {
            self::deny(self::t('LBL_SG_DENY_EDIT_ROLE', $role), 'edit role=' . $bean->id);
        }
    }

    public function roleBeforeDelete($bean, $event, $arguments)
    {
        if (!self::currentSupervisorId()) {
            return;
        }
        if (self::isSupervisorRoleId($bean->id)) {
            self::deny(self::t('LBL_SG_DENY_DELETE_ROLE', self::supervisorRoleName()), 'delete role=' . $bean->id);
        }
    }

    /** before_relationship_delete on Users and ACLRoles. */
    public function relBeforeDelete($bean, $event, $arguments)
    {
        if (!self::currentSupervisorId()) {
            return;
        }
        $roleId = '';
        if (($bean->module_dir ?? '') === 'ACLRoles') {
            $roleId = $bean->id;
        } elseif (($arguments['related_module'] ?? '') === 'ACLRoles') {
            $roleId = $arguments['related_id'] ?? '';
        }
        if ($roleId && self::isSupervisorRoleId($roleId)) {
            self::deny(self::t('LBL_SG_DENY_REMOVE_ROLE', self::supervisorRoleName()), 'remove from role=' . $roleId);
        }
    }

    /* ================================================================
     *  5) "Supervisor" option in the User Type dropdown
     * ================================================================ */

    /** Application hook after_ui_frame: add the option to the user edit form. */
    public function injectUserTypeOption($event, $arguments)
    {
        if (($_REQUEST['module'] ?? '') !== 'Users' || ($_REQUEST['action'] ?? '') !== 'EditView'
            || !empty($_REQUEST['ajax_load']) || !empty($_REQUEST['to_pdf']) || !empty($_REQUEST['sugar_body_only'])
            || empty($GLOBALS['current_user']->id) || empty($GLOBALS['current_user']->is_admin)) {
            return;
        }
        $record = $_REQUEST['record'] ?? '';
        $cfg = [
            'key'      => self::SUPERVISOR_TYPE_KEY,
            'label'    => self::t('LBL_SG_USER_TYPE'),
            'desc'     => self::t('LBL_SG_USER_TYPE_DESC'),
            'isSup'    => $record !== '' && self::isSupervisorId($record),
            'actorSup' => self::isSupervisor($GLOBALS['current_user']),
            'self'     => $record !== '' && $record === $GLOBALS['current_user']->id,
        ];
        $json = json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        echo <<<HTML
<script>
(function () {
  var cfg = {$json};
  function run() {
    var sel = document.querySelector('select#UserType');
    if (!sel || sel.dataset.sgtSup) return;
    sel.dataset.sgtSup = '1';
    var form = sel.form;
    var adminOpt = sel.querySelector('option[value="Administrator"]');

    // A supervisor editing another user may not choose Administrator.
    if (cfg.actorSup) {
      if (adminOpt && !cfg.self && sel.value !== 'Administrator') adminOpt.remove();
      return;
    }
    if (!adminOpt || sel.disabled || cfg.self) return;

    var opt = new Option(cfg.label, cfg.key);
    adminOpt.parentNode.insertBefore(opt, adminOpt.nextSibling);
    if (cfg.isSup) sel.value = cfg.key;

    if (form && !form.querySelector('input[name="sgt_usertype_form"]')) {
      var h = document.createElement('input');
      h.type = 'hidden'; h.name = 'sgt_usertype_form'; h.value = '1';
      form.appendChild(h);
    }

    function refresh() {
      if (sel.value !== cfg.key) return;
      // Apply the Administrator UI behaviour, then show Supervisor again.
      if (typeof window.user_status_display === 'function') {
        sel.value = 'Administrator';
        try { window.user_status_display(sel); } catch (e) {}
        sel.value = cfg.key;
      }
      var d = document.getElementById('UserTypeDesc');
      if (d) d.textContent = cfg.desc;
    }
    sel.addEventListener('change', refresh);
    refresh();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
  setTimeout(run, 500);
})();
</script>
HTML;
    }

    /** Users after_save: add or remove the Supervisor role according to the chosen user type. */
    public function userAfterSave($bean, $event, $arguments)
    {
        if (self::$requestedSupervisorFlag === null || empty($bean->id)
            || empty($GLOBALS['current_user']->is_admin) || self::isSupervisor($GLOBALS['current_user'])) {
            return;
        }
        $db = DBManagerFactory::getInstance();
        $roleId = $db->getOne('SELECT id FROM acl_roles WHERE deleted = 0 AND name = ' . $db->quoted(self::supervisorRoleName()));
        if (empty($roleId)) {
            $role = BeanFactory::newBean('ACLRoles');
            $role->name = self::supervisorRoleName();
            $role->description = self::t('LBL_SG_ROLE_DESC');
            $roleId = $role->save();
        }
        $uid = $db->quoted($bean->id);
        $rid = $db->quoted($roleId);
        $has = $db->getOne("SELECT id FROM acl_roles_users WHERE deleted = 0 AND user_id = $uid AND role_id = $rid");

        if (self::$requestedSupervisorFlag === 1 && empty($has)) {
            $now = $db->quoted(TimeDate::getInstance()->nowDb());
            $db->query('INSERT INTO acl_roles_users (id, role_id, user_id, date_modified, deleted) VALUES ('
                . $db->quoted(create_guid()) . ", $rid, $uid, $now, 0)");
        } elseif (self::$requestedSupervisorFlag === 0 && !empty($has)) {
            $now = $db->quoted(TimeDate::getInstance()->nowDb());
            $db->query("UPDATE acl_roles_users SET deleted = 1, date_modified = $now WHERE user_id = $uid AND role_id = $rid AND deleted = 0");
        }
        unset(self::$cache[$bean->id]);
        if (!empty($GLOBALS['log'])) {
            $GLOBALS['log']->info('SupervisorGuard: user ' . $bean->id . ' supervisor=' . self::$requestedSupervisorFlag);
        }
    }
}
