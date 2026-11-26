# Changelog

All notable changes to this project are documented here. / Ghi lại các thay đổi đáng chú ý của dự án.

## 1.2.0 — 2026-11-26
- **Multilingual messages**: all user-facing texts moved to SuiteCRM application language files (`LBL_SG_*`), with English (`en_us`) and Vietnamese (`vi_VN`) included. Messages follow each user's language, with English as the fallback.
- English code comments, manifest description and install messages.
- Documentation in English (`README.md`) and Vietnamese (`README.vi.md`).
- *VI:* Thông báo đa ngôn ngữ (tiếng Anh, tiếng Việt), hiển thị theo ngôn ngữ của từng user; tài liệu song ngữ.

## 1.1.1 — 2026-11-26
- Hide the **Module Settings** and **Email** groups from supervisors, and block their configuration URLs. Users' personal mailbox pages still work.
- *VI:* Ẩn thêm nhóm Module Settings và Email, chặn URL cấu hình của hai nhóm này.

## 1.1.0 — 2026-11-26
- New **Supervisor** option in the *User Type* dropdown: the user is saved as an administrator and added to or removed from the Supervisor role automatically.
- When a supervisor edits another user, the Administrator option is hidden.
- *VI:* Thêm loại user Supervisor trong dropdown, tự động gán hoặc gỡ Role.

## 1.0.1 — 2026-11-26
- Supervisors can no longer create, promote, edit, delete or reset passwords of administrators.
- Supervisors can no longer remove users from the Supervisor role, or edit or delete that role.
- *VI:* Chặn sửa, xóa, cấp quyền admin; bảo vệ Role Supervisor.

## 1.0.0 — 2026-11-26
- First release: technical tools (Admin Tools, Developer Tools, Schedulers, Connectors, Elasticsearch, OAuth) hidden and blocked by URL for administrators in the "Supervisor" role.
- *VI:* Bản đầu tiên: ẩn và chặn qua URL các công cụ kỹ thuật với user admin có Role "Supervisor".
