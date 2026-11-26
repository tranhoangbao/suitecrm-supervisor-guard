<?php
// Included at the end of modules/Administration/metadata/adminpaneldefs.php,
// after $admin_group_header is built: hides technical items from supervisors.
require_once 'custom/include/SupervisorGuard/SupervisorGuard.php';

if (isset($admin_group_header) && is_array($admin_group_header)
    && SupervisorGuard::isSupervisor($GLOBALS['current_user'] ?? null)) {
    $admin_group_header = SupervisorGuard::filterAdminPanel($admin_group_header);
}
