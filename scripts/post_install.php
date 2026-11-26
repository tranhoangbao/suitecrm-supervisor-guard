<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

function post_install()
{
    global $sugar_config;
    $db = DBManagerFactory::getInstance();
    $name = !empty($sugar_config['supervisor_role_name']) ? $sugar_config['supervisor_role_name'] : 'Supervisor';

    $exists = $db->getOne('SELECT id FROM acl_roles WHERE deleted = 0 AND name = ' . $db->quoted($name));
    if (empty($exists)) {
        $role = BeanFactory::newBean('ACLRoles');
        $role->name = $name;
        $role->description = 'Đánh dấu user admin bị giới hạn công cụ quản trị kỹ thuật (Supervisor Guard).';
        $role->save();
        echo "Đã tạo Role \"$name\". Gán Role này cho các user admin là Supervisor.<br>";
    } else {
        echo "Role \"$name\" đã có sẵn.<br>";
    }

    if (function_exists('sugar_cache_reset')) {
        sugar_cache_reset();
    }
    echo 'Supervisor Guard đã cài xong.<br>';
}
