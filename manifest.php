<?php
$manifest = [
    'acceptable_sugar_versions' => ['regex_matches' => ['6\\.5\\..*']],
    'acceptable_sugar_flavors'  => ['CE'],
    'name'             => 'Supervisor Guard',
    'description'      => 'Ẩn và chặn các công cụ quản trị kỹ thuật (Studio, Module Builder, Repair, Upgrade, Schedulers, Connectors, Backup, Developer Tools) và không cho sửa/xóa/cấp quyền admin, không cho tự gỡ Role, với user admin có Role "Supervisor". Thêm loại user Supervisor trong form user.',
    'author'           => 'Trần Hoàng Bảo',
    'published_date'   => '2026-11-26',
    'version'          => '1.1.1',
    'type'             => 'module',
    'is_uninstallable' => true,
    'remove_tables'    => 'prompt',
];

$installdefs = [
    'id' => 'sgt_supervisor_guard',
    'copy' => [
        [
            'from' => '<basepath>/files/custom/include/SupervisorGuard/SupervisorGuard.php',
            'to'   => 'custom/include/SupervisorGuard/SupervisorGuard.php',
        ],
    ],
    'administration' => [
        ['from' => '<basepath>/files/admin/zz_supervisor_filter.php'],
    ],
    'logic_hooks' => [
        [
            'module' => '', 'hook' => 'after_session_start', 'order' => 90,
            'description' => 'Supervisor guard guard',
            'file' => 'custom/include/SupervisorGuard/SupervisorGuard.php',
            'class' => 'SupervisorGuard', 'function' => 'guard',
        ],
        [
            'module' => 'Users', 'hook' => 'before_save', 'order' => 90,
            'description' => 'Supervisor guard userBeforeSave',
            'file' => 'custom/include/SupervisorGuard/SupervisorGuard.php',
            'class' => 'SupervisorGuard', 'function' => 'userBeforeSave',
        ],
        [
            'module' => 'Users', 'hook' => 'before_delete', 'order' => 90,
            'description' => 'Supervisor guard userBeforeDelete',
            'file' => 'custom/include/SupervisorGuard/SupervisorGuard.php',
            'class' => 'SupervisorGuard', 'function' => 'userBeforeDelete',
        ],
        [
            'module' => 'Employees', 'hook' => 'before_save', 'order' => 90,
            'description' => 'Supervisor guard userBeforeSave',
            'file' => 'custom/include/SupervisorGuard/SupervisorGuard.php',
            'class' => 'SupervisorGuard', 'function' => 'userBeforeSave',
        ],
        [
            'module' => 'Employees', 'hook' => 'before_delete', 'order' => 90,
            'description' => 'Supervisor guard userBeforeDelete',
            'file' => 'custom/include/SupervisorGuard/SupervisorGuard.php',
            'class' => 'SupervisorGuard', 'function' => 'userBeforeDelete',
        ],
        [
            'module' => 'Users', 'hook' => 'before_relationship_delete', 'order' => 90,
            'description' => 'Supervisor guard relBeforeDelete',
            'file' => 'custom/include/SupervisorGuard/SupervisorGuard.php',
            'class' => 'SupervisorGuard', 'function' => 'relBeforeDelete',
        ],
        [
            'module' => 'ACLRoles', 'hook' => 'before_save', 'order' => 90,
            'description' => 'Supervisor guard roleBeforeSave',
            'file' => 'custom/include/SupervisorGuard/SupervisorGuard.php',
            'class' => 'SupervisorGuard', 'function' => 'roleBeforeSave',
        ],
        [
            'module' => 'ACLRoles', 'hook' => 'before_delete', 'order' => 90,
            'description' => 'Supervisor guard roleBeforeDelete',
            'file' => 'custom/include/SupervisorGuard/SupervisorGuard.php',
            'class' => 'SupervisorGuard', 'function' => 'roleBeforeDelete',
        ],
        [
            'module' => 'ACLRoles', 'hook' => 'before_relationship_delete', 'order' => 90,
            'description' => 'Supervisor guard relBeforeDelete',
            'file' => 'custom/include/SupervisorGuard/SupervisorGuard.php',
            'class' => 'SupervisorGuard', 'function' => 'relBeforeDelete',
        ],
        [
            'module' => '', 'hook' => 'after_ui_frame', 'order' => 90,
            'description' => 'Supervisor guard injectUserTypeOption',
            'file' => 'custom/include/SupervisorGuard/SupervisorGuard.php',
            'class' => 'SupervisorGuard', 'function' => 'injectUserTypeOption',
        ],
        [
            'module' => 'Users', 'hook' => 'after_save', 'order' => 90,
            'description' => 'Supervisor guard userAfterSave',
            'file' => 'custom/include/SupervisorGuard/SupervisorGuard.php',
            'class' => 'SupervisorGuard', 'function' => 'userAfterSave',
        ],
    ],
    'post_install' => ['<basepath>/scripts/post_install.php'],
];
