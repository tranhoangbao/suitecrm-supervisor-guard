# Supervisor Guard cho SuiteCRM 7

[English](README.md) · **Tiếng Việt**

Gói cài qua **Module Loader** của SuiteCRM 7.x, tạo loại user **Supervisor**: một tài khoản *admin bị giới hạn*. Supervisor vẫn có quyền admin để quản lý user, role, security group và cấu hình hệ thống, nhưng **không dùng được các công cụ quản trị kỹ thuật** và **không động được vào tài khoản admin khác**.

Trường hợp dùng điển hình: giao cho trưởng phòng hoặc quản lý văn phòng quyền quản lý user và phân quyền, mà không sợ họ làm hỏng hệ thống bằng Studio, Module Builder, Repair hay Module Loader.

---

## Tính năng

### 1. Trang Quản trị chỉ hiện các mục được phép
Supervisor **không thấy** các mục sau:

| Nhóm / mục bị ẩn | Gồm |
|---|---|
| Admin Tools | Repair, Backups, Diagnostic, Import, Module Loader, Upgrade Wizard |
| Developer Tools | Studio, Module Builder, Rename Modules, Dropdown Editor, iFrames, Workflow Manager |
| Module Settings | Activity Streams, Business Hours, AOP, Calendar Sync, Group Tabs, Connectors, Module hiển thị và Subpanel, History Subpanel, Releases, AOS |
| Email | Email Settings, Campaign Email, Inbound / Outbound mailboxes, External OAuth, Email Queue |
| Mục lẻ | Schedulers, Elasticsearch, OAuth2 Clients, OAuth Keys |

Supervisor vẫn thấy: **Users & Authentication** (Users, Roles, Password, Security Groups), **Hệ thống** (System Settings, Currencies, Languages, Locale, PDF, Search, Themes) và **Google Suite**.

### 2. Chặn truy cập trực tiếp bằng URL
Mọi URL tới các công cụ trên, ví dụ `index.php?module=ModuleBuilder&action=index&type=studio`, đều trả về **HTTP 403** kèm trang "Không có quyền truy cập", và lượt truy cập bị ghi vào `suitecrm.log` ở mức `security`.

### 3. Bảo vệ tài khoản admin
Supervisor **không thể**:
- tạo user admin, hoặc nâng user thường lên admin;
- mở form sửa, lưu, đổi hoặc gửi mật khẩu, xóa **user admin khác**;
- xóa tài khoản của chính mình;
- gỡ bất kỳ user nào, kể cả chính mình, khỏi Role **Supervisor**, hoặc sửa, đổi tên, xóa Role đó.

Supervisor **vẫn có thể**: tạo, sửa, xóa user thường; xem chi tiết user admin; sửa hồ sơ của chính mình; quản lý các role khác.

### 4. Loại user "Supervisor" trong dropdown
Trong form tạo/sửa user, dropdown **Loại người dùng** có thêm option **Supervisor**. Khi admin chọn option này:
- user được lưu là admin (`is_admin = 1`);
- user được tự động gán Role **Supervisor**.

Nếu đổi user từ Supervisor sang Administrator hoặc User thường, Role Supervisor được tự động gỡ.

### 5. Đa ngôn ngữ
Mọi thông báo đều lấy từ file ngôn ngữ của SuiteCRM và hiển thị theo ngôn ngữ của từng user. Gói có sẵn **tiếng Anh** (`en_us`) và **tiếng Việt** (`vi_VN`). Xem [Thêm ngôn ngữ](#thêm-ngôn-ngữ).

---

## Yêu cầu
- SuiteCRM **7.x** (`sugar_version` 6.5.x), bản Community Edition
- PHP 7.4 trở lên

## Cài đặt
1. Tải file `SupervisorGuard_x.y.z.zip` từ mục [Releases](../../releases), hoặc [tự build](#build-gói-từ-mã-nguồn).
2. Đăng nhập bằng **admin gốc** (không phải Supervisor), vào **Quản trị → Module Loader**, tải file zip lên rồi bấm **Install**.
3. Kiểm tra trong **Quản trị → Role Management** đã có Role **Supervisor**. Nếu chưa có, tạo role tên đúng `Supervisor`; phần quyền để mặc định.
4. Tạo hoặc sửa user, chọn **Loại người dùng = Supervisor**. Với user admin có sẵn, chỉ cần gán Role Supervisor.

> **Nâng cấp:** gỡ bản cũ trong Module Loader rồi cài bản mới. Role và các user đã gán vẫn giữ nguyên.

## Gỡ cài đặt
Vào **Quản trị → Module Loader → Uninstall**. Các file, hook, chuỗi ngôn ngữ và phần lọc trang Quản trị được xóa. Role "Supervisor" được giữ lại; muốn thì xóa bằng tay.

## Tùy chỉnh

| Muốn thay đổi | Sửa ở đâu |
|---|---|
| Tên Role dùng để nhận diện Supervisor | `config_override.php`: `$sugar_config['supervisor_role_name'] = 'Tên role';` |
| Nhóm hoặc mục bị ẩn trên trang Quản trị | `SupervisorGuard::$hiddenGroups`, `SupervisorGuard::$hiddenItems` |
| Module hoặc action bị chặn qua URL | `$blockedModules`, `$blockedAdminActionRegex`, `$blockedModuleActions` |
| Cách nhận diện Supervisor (ví dụ dùng custom field) | Hàm `SupervisorGuard::isSupervisorId()` |
| Nội dung thông báo | `files/language/<ngôn ngữ>.lang.php` |

Code nằm trong `files/custom/include/SupervisorGuard/SupervisorGuard.php`. Sửa xong thì build lại gói và cài lại.

### Thêm ngôn ngữ
1. Chép `files/language/en_us.lang.php` thành `files/language/<mã>.lang.php` (ví dụ `de_DE`) rồi dịch phần nội dung.
2. Thêm một dòng vào mục `language` trong `manifest.php`:
   ```php
   ['from' => '<basepath>/files/language/de_DE.lang.php', 'to_module' => 'application', 'language' => 'de_DE'],
   ```
3. Build lại gói. Hoan nghênh pull request bổ sung bản dịch.

## Cách hoạt động

| Thành phần | Hook / extension | Việc làm |
|---|---|---|
| Lọc trang Quản trị | Extension `Administration` (`administration.ext.php`) | Bỏ các nhóm và mục khỏi `$admin_group_header` |
| Chặn URL, đổi loại user | Application hook `after_session_start` | Kiểm tra `module`/`action`; đổi `UserType=SGT_Supervisor` thành `Administrator` trước khi lưu |
| Bảo vệ admin | `Users`/`Employees` `before_save`, `before_delete` | Chặn tạo, nâng, sửa, xóa admin |
| Bảo vệ Role | `ACLRoles` `before_save`, `before_delete`; `Users`/`ACLRoles` `before_relationship_delete` | Chặn sửa, xóa Role và gỡ user khỏi Role |
| Dropdown Supervisor | Application hook `after_ui_frame` | Chèn option vào `select#UserType` trên Users EditView |
| Gán, gỡ Role | `Users` `after_save` | Đồng bộ Role Supervisor theo loại user đã chọn |
| Thông báo | Language extension của application | Các chuỗi `LBL_SG_*` trong `app_strings` |

Gói không sửa file core nào của SuiteCRM; mọi thứ nằm trong `custom/`.

## Hạn chế đã biết
- Supervisor vẫn là admin, nên **xem và sửa được mọi bản ghi dữ liệu** của mọi module, vì ACL dữ liệu không áp dụng cho admin. Gói chỉ giới hạn công cụ quản trị và tài khoản admin.
- Trang chi tiết và danh sách user vẫn hiển thị loại người dùng của Supervisor là "Administrator". Chỉ form tạo/sửa user hiện "Supervisor".
- Option Supervisor không được chèn khi form sửa user mở bằng Ajax UI (`ajax_load=1`).

## Build gói từ mã nguồn
```bash
./build.sh          # tạo dist/SupervisorGuard_<version>.zip theo version trong manifest.php
```

## Cấu trúc thư mục
```
manifest.php                                              # khai báo gói cho Module Loader
scripts/post_install.php                                  # tạo Role "Supervisor" khi cài
files/custom/include/SupervisorGuard/SupervisorGuard.php  # toàn bộ logic
files/admin/zz_supervisor_filter.php                      # extension lọc trang Quản trị
files/language/*.lang.php                                 # bản dịch
build.sh                                                  # đóng gói zip
```

## Đóng góp
Hoan nghênh issue và pull request. Khi báo lỗi, vui lòng ghi rõ phiên bản SuiteCRM, phiên bản PHP và các dòng liên quan trong `suitecrm.log` hoặc error log của PHP.

## Giấy phép
Phát hành theo [GNU AGPL v3.0](LICENSE), cùng giấy phép với SuiteCRM.

© 2026 Trần Hoàng Bảo
