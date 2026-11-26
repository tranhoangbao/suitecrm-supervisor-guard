# Changelog

## 1.1.1 — 2026-11-26
- Ẩn thêm nhóm **Module Settings** và **Email** khỏi trang Quản trị của Supervisor.
- Chặn URL tới các trang cấu hình của hai nhóm này. Trang hộp thư cá nhân của user vẫn dùng được.

## 1.1.0 — 2026-11-26
- Thêm option **Supervisor** vào dropdown *Loại người dùng*. User được lưu là admin và tự động gán hoặc gỡ Role Supervisor.
- Khi Supervisor sửa user khác, option Administrator bị ẩn.

## 1.0.1 — 2026-11-26
- Chặn Supervisor tạo, nâng, sửa, xóa, đổi mật khẩu user admin.
- Chặn Supervisor gỡ user khỏi Role Supervisor, hoặc sửa, xóa Role đó.

## 1.0.0 — 2026-11-26
- Bản đầu tiên: ẩn và chặn qua URL các công cụ kỹ thuật (Admin Tools, Developer Tools, Schedulers, Connectors, Elasticsearch, OAuth) với user admin có Role "Supervisor".
