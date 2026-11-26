<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

/** Create the "Supervisor" ACL role if it does not exist yet. */
function post_install()
{
    global $sugar_config;
    $db = DBManagerFactory::getInstance();
    $name = !empty($sugar_config['supervisor_role_name']) ? $sugar_config['supervisor_role_name'] : 'Supervisor';

    $exists = $db->getOne('SELECT id FROM acl_roles WHERE deleted = 0 AND name = ' . $db->quoted($name));
    if (empty($exists)) {
        $role = BeanFactory::newBean('ACLRoles');
        $role->name = $name;
        $role->description = 'Marks restricted administrators (Supervisor Guard).';
        $role->save();
        echo 'Created role "' . htmlspecialchars($name) . '". Assign it to administrators who should be supervisors.<br>';
    } else {
        echo 'Role "' . htmlspecialchars($name) . '" already exists.<br>';
    }

    if (function_exists('sugar_cache_reset')) {
        sugar_cache_reset();
    }
    echo 'Supervisor Guard installed.<br>';
}
