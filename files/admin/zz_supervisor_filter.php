<?php
// Được include ở cuối modules/Administration/metadata/adminpaneldefs.php
// (sau khi build xong $admin_group_header) -> ẩn mục kỹ thuật với Supervisor.
require_once 'custom/include/SupervisorGuard/SupervisorGuard.php';

if (isset($admin_group_header) && is_array($admin_group_header)
    && SupervisorGuard::isSupervisor($GLOBALS['current_user'] ?? null)) {
    $admin_group_header = SupervisorGuard::filterAdminPanel($admin_group_header);
}
