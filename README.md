# Supervisor Guard for SuiteCRM 7

**English** · [Tiếng Việt](README.vi.md)

A **Module Loader** package for SuiteCRM 7.x that adds a **Supervisor** user type: a *restricted administrator*. Supervisors keep administrator rights to manage users, roles, security groups and system settings, but they **cannot use technical administration tools** and **cannot touch other administrator accounts**.

Typical use: give an office manager or team lead the power to manage users and permissions, without letting them break the system with Studio, Module Builder, Repair or the Module Loader.

---

## Features

### 1. The Admin page shows only allowed sections
Supervisors **do not see**:

| Hidden group / item | Contains |
|---|---|
| Admin Tools | Repair, Backups, Diagnostic, Import, Module Loader, Upgrade Wizard |
| Developer Tools | Studio, Module Builder, Rename Modules, Dropdown Editor, iFrames, Workflow Manager |
| Module Settings | Activity Streams, Business Hours, AOP, Calendar Sync, Group Tabs, Connectors, Display Modules & Subpanels, History Subpanel, Releases, AOS |
| Email | Email Settings, Campaign Email, Inbound / Outbound mailboxes, External OAuth, Email Queue |
| Single items | Schedulers, Elasticsearch, OAuth2 Clients, OAuth Keys |

Supervisors still see **Users & Authentication** (Users, Roles, Passwords, Security Groups), **System** (System Settings, Currencies, Languages, Locale, PDF, Search, Themes) and **Google Suite**.

### 2. Direct URLs are blocked
Every URL to the tools above, e.g. `index.php?module=ModuleBuilder&action=index&type=studio`, returns **HTTP 403** with an "Access denied" page. The attempt is written to `suitecrm.log` at `security` level.

### 3. Administrator accounts are protected
Supervisors **cannot**:
- create an administrator, or promote a regular user to administrator;
- open the edit form of, save, change or send the password of, or delete **another administrator**;
- delete their own account;
- remove any user, including themselves, from the **Supervisor** role, or edit, rename or delete that role.

Supervisors **can still** create, edit and delete regular users; view administrator details; edit their own profile; manage other roles.

### 4. "Supervisor" in the User Type dropdown
The user edit form gets a new **Supervisor** option in the **User Type** dropdown. When an administrator chooses it:
- the user is saved as an administrator (`is_admin = 1`);
- the user is added to the **Supervisor** role automatically.

Switching a user from Supervisor to Administrator or Regular User removes the role automatically.

### 5. Multilingual
All messages come from SuiteCRM language files and follow each user's language. Included: **English** (`en_us`) and **Vietnamese** (`vi_VN`). See [Adding a language](#adding-a-language).

---

## Requirements
- SuiteCRM **7.x** (`sugar_version` 6.5.x), Community Edition
- PHP 7.4 or later

## Installation
1. Download `SupervisorGuard_x.y.z.zip` from [Releases](../../releases), or [build it](#building-from-source).
2. Log in as a **regular administrator** (not a supervisor) and go to **Admin → Module Loader**. Upload the zip, then click **Install**.
3. In **Admin → Role Management**, check that the **Supervisor** role exists. If it does not, create a role named exactly `Supervisor` and leave its permissions at their defaults.
4. Create or edit a user and set **User Type = Supervisor**. For an existing administrator, you can simply add them to the Supervisor role.

> **Upgrading:** uninstall the old version in Module Loader, then install the new one. The role and its members are kept.

## Uninstalling
**Admin → Module Loader → Uninstall**. Files, hooks, language strings and the Admin page filter are removed. The "Supervisor" role is kept; delete it manually if you no longer need it.

## Customisation

| To change | Edit |
|---|---|
| The role name used to identify supervisors | `config_override.php`: `$sugar_config['supervisor_role_name'] = 'My role';` |
| Hidden Admin page groups / items | `SupervisorGuard::$hiddenGroups`, `SupervisorGuard::$hiddenItems` |
| Modules / actions blocked by URL | `$blockedModules`, `$blockedAdminActionRegex`, `$blockedModuleActions` |
| How supervisors are identified (e.g. a custom field) | `SupervisorGuard::isSupervisorId()` |
| Messages | `files/language/<lang>.lang.php` |

Code lives in `files/custom/include/SupervisorGuard/SupervisorGuard.php`. Rebuild and reinstall the package after editing.

### Adding a language
1. Copy `files/language/en_us.lang.php` to `files/language/<lang>.lang.php` (e.g. `de_DE`) and translate the values.
2. Add a line to the `language` section of `manifest.php`:
   ```php
   ['from' => '<basepath>/files/language/de_DE.lang.php', 'to_module' => 'application', 'language' => 'de_DE'],
   ```
3. Rebuild the package. Pull requests with new translations are welcome.

## How it works

| Component | Hook / extension | What it does |
|---|---|---|
| Admin page filter | `Administration` extension (`administration.ext.php`) | Removes groups and items from `$admin_group_header` |
| URL guard, user type mapping | Application hook `after_session_start` | Checks `module`/`action`; maps `UserType=SGT_Supervisor` to `Administrator` before the user is saved |
| Administrator protection | `Users`/`Employees` `before_save`, `before_delete` | Blocks creating, promoting, editing, deleting administrators |
| Role protection | `ACLRoles` `before_save`, `before_delete`; `Users`/`ACLRoles` `before_relationship_delete` | Blocks editing or deleting the role and removing members |
| Supervisor dropdown option | Application hook `after_ui_frame` | Adds the option to `select#UserType` on Users EditView |
| Role sync | `Users` `after_save` | Adds or removes the Supervisor role according to the chosen user type |
| Messages | Application language extension | `LBL_SG_*` strings in `app_strings` |

No SuiteCRM core file is modified; everything is installed under `custom/`.

## Known limitations
- Supervisors are still administrators, so they **can view and edit every data record** in every module: record-level ACL does not apply to administrators. This package only restricts administration tools and administrator accounts.
- The user detail and list views still show a supervisor's type as "Administrator". Only the edit form shows "Supervisor".
- The Supervisor option is not injected when the user edit form is opened through the Ajax UI (`ajax_load=1`).

## Building from source
```bash
./build.sh          # creates dist/SupervisorGuard_<version>.zip using the version in manifest.php
```

## Project layout
```
manifest.php                                              # Module Loader manifest
scripts/post_install.php                                  # creates the "Supervisor" role
files/custom/include/SupervisorGuard/SupervisorGuard.php  # all logic
files/admin/zz_supervisor_filter.php                      # Admin page filter extension
files/language/*.lang.php                                 # translations
build.sh                                                  # packaging script
```

## Contributing
Issues and pull requests are welcome. When reporting a bug, please include your SuiteCRM and PHP versions and the related lines from `suitecrm.log` or the PHP error log.

## License
Released under the [GNU AGPL v3.0](LICENSE), the same license as SuiteCRM.

© 2026 Trần Hoàng Bảo
