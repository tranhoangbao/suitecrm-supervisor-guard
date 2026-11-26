<?php
/**
 * Supervisor = user admin SuiteCRM (is_admin = 1) nhưng bị ẩn và chặn
 * các công cụ quản trị kỹ thuật (Studio, Module Builder, Repair, Upgrade,
 * Schedulers, Connectors, Backup, Developer Tools...).
 *
 * Cách nhận diện Supervisor: user admin có gán Role tên "Supervisor"
 * (đổi tên trong config_override.php: $sugar_config['supervisor_role_name']).
 * Nếu hệ thống của bạn đánh dấu Supervisor theo cách khác (custom field,
 * user_name...), chỉ cần sửa hàm isSupervisorId() bên dưới.
 */
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

class SupervisorGuard
{
    /* ---------- Trang Quản trị: những gì bị ẩn ---------- */

    /** Ẩn nguyên nhóm (theo nhãn tiêu đề nhóm trong adminpaneldefs.php). */
    public static $hiddenGroups = [
        'LBL_ADMIN_TOOLS_TITLE', // Admin Tools: Repair, Backups, Diagnostic, Import, Module Loader, Upgrade Wizard
        'LBL_STUDIO_TITLE',      // Developer Tools: Studio, iFrames, Rename Tabs, Module Builder, Dropdown Editor, Workflow
        'LBL_MODULE_ADMIN',      // Module Settings: Activity Streams, Business Hours, AOP, Calendar Sync, Group Tabs, Connectors, Tabs & Subpanels, History Subpanel, Releases, AOS
        'LBL_EMAIL_TITLE',       // Email: Email Settings, Campaign Email, Inbound/Outbound mailboxes, External OAuth, Email Queue
    ];

    /** Ẩn từng mục lẻ trong các nhóm còn lại (key trong $admin_option_defs). */
    public static $hiddenItems = [
        'scheduler',            // Schedulers
        'connector_settings',   // Connectors
        'configure_group_tabs', // dùng Studio wizard
        'elastic_search',       // Elasticsearch
        'oauth2_clients',       // OAuth2 Clients & Tokens (API)
        'oauth_keys',           // OAuth Keys (API)
    ];

    /* ---------- Chặn truy cập trực tiếp qua URL ---------- */

    /** Chặn toàn bộ các module này. */
    public static $blockedModules = [
        'ModuleBuilder', 'Studio', 'UpgradeWizard', 'Schedulers', 'SchedulersJobs',
        'Connectors', 'iFrames', 'OAuth2Clients', 'OAuth2Tokens', 'OAuthKeys', 'OAuthTokens',
        'EmailMan', 'ExternalOAuthProvider', 'Releases',
    ];

    /** Chặn action cụ thể của các module khác (module => regex action). */
    public static $blockedModuleActions = [
        'SugarFeed'               => '/^AdminSettings$/i',
        'Configurator'            => '/^historyContactsEmails$/i',
        // Chỉ chặn trang danh sách quản trị; user vẫn tự cấu hình hộp thư cá nhân được
        'InboundEmail'            => '/^index$/i',
        'OutboundEmailAccounts'   => '/^index$/i',
        'ExternalOAuthConnection' => '/^index$/i',
    ];

    /** Chặn các action của module Administration khớp regex này. */
    public static $blockedAdminActionRegex =
        '/^(Upgrade|UpgradeWizard|UpgradeAccess|Backups?|Diagnostic|Repair|Rebuild|QuickRepair|callRebuild|ExpandDatabase|ElasticSearch|RepairXSS|DisplayWarnings|UnifiedSearchAdvanced|BusinessHours|AOPAdmin|AOSAdmin|CalendarSyncSettings|ConfigureTabs|SaveTabs)/i';

    /* ------------------------------------------------------------------ */

    private static $cache = [];

    public static function isSupervisorId($userId)
    {
        if (empty($userId)) {
            return false;
        }
        if (isset(self::$cache[$userId])) {
            return self::$cache[$userId];
        }
        $db = DBManagerFactory::getInstance();
        $roleName = !empty($GLOBALS['sugar_config']['supervisor_role_name'])
            ? $GLOBALS['sugar_config']['supervisor_role_name'] : 'Supervisor';

        $sql = "SELECT u.id FROM users u
                  JOIN acl_roles_users aru ON aru.user_id = u.id AND aru.deleted = 0
                  JOIN acl_roles r ON r.id = aru.role_id AND r.deleted = 0
                 WHERE u.id = " . $db->quoted($userId) . "
                   AND u.deleted = 0 AND u.is_admin = 1
                   AND r.name = " . $db->quoted($roleName);
        $row = $db->fetchOne($sql);

        return self::$cache[$userId] = !empty($row);
    }

    public static function isSupervisor($user)
    {
        return !empty($user) && !empty($user->id) && self::isSupervisorId($user->id);
    }

    /** Lọc $admin_group_header (gọi từ extension Administration). */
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
     *  Tiện ích
     * ================================================================ */

    private static $adminCache = [];

    const SUPERVISOR_TYPE_KEY = 'SGT_Supervisor';
    /** null = form không gửi loại user; 1 = chọn Supervisor; 0 = chọn Admin/User thường. */
    private static $requestedSupervisorFlag = null;

    /** User (theo id) có phải admin không — đọc thẳng DB, không phụ thuộc bean. */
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

    public static function supervisorRoleName()
    {
        return !empty($GLOBALS['sugar_config']['supervisor_role_name'])
            ? $GLOBALS['sugar_config']['supervisor_role_name'] : 'Supervisor';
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

    /** Dừng request, trả trang/thông báo 403. */
    public static function deny($message, $logDetail = '')
    {
        $uid = $_SESSION['authenticated_user_id'] ?? '?';
        if (!empty($GLOBALS['log'])) {
            $GLOBALS['log']->security("SupervisorGuard: chặn user $uid — $message $logDetail");
        }
        $isAjax = !empty($_REQUEST['to_pdf']) || !empty($_REQUEST['sugar_body_only'])
            || (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || (($_REQUEST['action'] ?? '') === 'saveHTMLField');
        if (!headers_sent()) {
            http_response_code(403);
        }
        $msg = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        if ($isAjax) {
            echo 'Không có quyền: ' . $message;
        } else {
            echo '<!DOCTYPE html><meta charset="utf-8"><title>Không có quyền</title>'
               . '<div style="font-family:sans-serif;max-width:560px;margin:80px auto;text-align:center">'
               . '<h2>Không có quyền truy cập</h2>'
               . '<p>' . $msg . '</p>'
               . '<p><a href="javascript:history.back()">Quay lại</a> · '
               . '<a href="index.php?module=Administration&action=index">Về trang Quản trị</a></p></div>';
        }
        exit;
    }

    /* ================================================================
     *  1) Chặn URL — application hook after_session_start
     * ================================================================ */

    public function guard($event, $arguments)
    {
        if (empty($_SESSION['authenticated_user_id'])) {
            return;
        }
        $actorIsSupervisor = self::isSupervisorId($_SESSION['authenticated_user_id']);

        // Loại user "Supervisor" trong dropdown: đổi về Administrator trước khi Users/Save xử lý
        if (($_REQUEST['module'] ?? '') === 'Users' && ($_REQUEST['action'] ?? '') === 'Save'
            && !empty($_POST['sgt_usertype_form'])) {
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
        $selfId = $_SESSION['authenticated_user_id'];
        $module = $_REQUEST['module'] ?? '';
        $action = $_REQUEST['action'] ?? '';

        // Công cụ kỹ thuật
        if (in_array($module, self::$blockedModules, true)
            || ($module === 'Administration' && preg_match(self::$blockedAdminActionRegex, $action))
            || ($module === 'Import' && ($_REQUEST['import_module'] ?? '') === 'Administration')
            || (isset(self::$blockedModuleActions[$module]) && preg_match(self::$blockedModuleActions[$module], $action))) {
            self::deny('Tài khoản Supervisor không được dùng công cụ quản trị kỹ thuật này.', "module=$module action=$action");
        }

        // Thao tác ghi lên user admin khác (sửa, đổi/gửi mật khẩu, xóa)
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
                    self::deny('Supervisor không được sửa, đổi mật khẩu hoặc xóa tài khoản admin.', "module=$module action=$action record=$id");
                }
            }
        }
    }

    /* ================================================================
     *  2) Users / Employees — before_save, before_delete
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
            return; // tự sửa hồ sơ của chính mình: cho phép
        }
        if ($wasAdmin) {
            self::deny('Supervisor không được sửa tài khoản admin.', 'record=' . $bean->id);
        }
        if ($willBeAdmin) {
            self::deny('Supervisor không được tạo hoặc cấp quyền admin cho user.', 'record=' . ($bean->id ?: 'new'));
        }
    }

    public function userBeforeDelete($bean, $event, $arguments)
    {
        $selfId = self::currentSupervisorId();
        if (!$selfId) {
            return;
        }
        if ($bean->id === $selfId || self::isAdminId($bean->id)) {
            self::deny('Supervisor không được xóa tài khoản admin (kể cả chính mình).', 'record=' . $bean->id);
        }
    }

    /* ================================================================
     *  3) Bảo vệ Role "Supervisor" — không cho tự gỡ để thành admin đầy đủ
     * ================================================================ */

    public function roleBeforeSave($bean, $event, $arguments)
    {
        if (!self::currentSupervisorId()) {
            return;
        }
        $oldName = $bean->fetched_row['name'] ?? '';
        $role = self::supervisorRoleName();
        if ($oldName === $role || $bean->name === $role) {
            self::deny("Supervisor không được sửa Role \"$role\".", 'role=' . $bean->id);
        }
    }

    public function roleBeforeDelete($bean, $event, $arguments)
    {
        if (!self::currentSupervisorId()) {
            return;
        }
        if (self::isSupervisorRoleId($bean->id)) {
            self::deny('Supervisor không được xóa Role "' . self::supervisorRoleName() . '".', 'role=' . $bean->id);
        }
    }

    /** before_relationship_delete trên Users và ACLRoles. */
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
            self::deny('Supervisor không được gỡ user khỏi Role "' . self::supervisorRoleName() . '".', 'role=' . $roleId);
        }
    }

    /* ================================================================
     *  4) Loại user "Supervisor" trong dropdown User Type
     * ================================================================ */

    /** Application hook after_ui_frame: chèn option "Supervisor" vào form sửa user. */
    public function injectUserTypeOption($event, $arguments)
    {
        if (($_REQUEST['module'] ?? '') !== 'Users' || ($_REQUEST['action'] ?? '') !== 'EditView'
            || !empty($_REQUEST['ajax_load']) || !empty($_REQUEST['to_pdf']) || !empty($_REQUEST['sugar_body_only'])
            || empty($GLOBALS['current_user']->id) || empty($GLOBALS['current_user']->is_admin)) {
            return;
        }
        $record = $_REQUEST['record'] ?? '';
        $cfg = [
            'key'       => self::SUPERVISOR_TYPE_KEY,
            'label'     => 'Supervisor',
            'desc'      => 'Quản trị viên giới hạn: có quyền admin nhưng không dùng công cụ kỹ thuật '
                         . '(Studio, Repair, Module Loader…) và không sửa được tài khoản admin.',
            'isSup'     => $record !== '' && self::isSupervisorId($record),
            'actorSup'  => self::isSupervisor($GLOBALS['current_user']),
            'self'      => $record !== '' && $record === $GLOBALS['current_user']->id,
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

    // Supervisor đang sửa user khác: không cho chọn Admin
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
      // Áp dụng các xử lý giao diện của loại Administrator, rồi giữ hiển thị Supervisor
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

    /** Users after_save: đồng bộ Role "Supervisor" theo loại user đã chọn. */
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
            $role->description = 'Đánh dấu user admin bị giới hạn (Supervisor Guard).';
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
