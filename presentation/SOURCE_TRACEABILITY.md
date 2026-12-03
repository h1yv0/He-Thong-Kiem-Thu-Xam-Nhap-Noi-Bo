# Đối chiếu slide với mã nguồn

Mốc đối chiếu b1618e7. Đường dẫn tính từ gốc kho mã nguồn. Tên sau `::` là thành phần hoặc phương thức. Phần ghi chú của mỗi slide lưu cùng các nguồn này. Các giới hạn của bằng chứng được nêu trong PROJECT_ANALYSIS.md.

## 01 · HỆ THỐNG QUẢN LÝ KIỂM THỬ NỘI BỘ

Giới thiệu phạm vi bảo vệ đồ án

- `README.md`
- `app/controllers/EngagementController.php`
- `database/schema.sql`

## 02 · Phạm vi của hệ thống quản lý kiểm thử

Định vị ứng dụng trong bộ phận an ninh mạng

- `README.md`
- `app/controllers/EngagementController.php::show`
- `app/controllers/PentestResultController.php`
- `app/controllers/ReportController.php`

## 03 · Kiến trúc ứng dụng web PHP theo MVC

Giải thích các tầng và đường đi của yêu cầu

- `public/index.php`
- `app/core/Router.php::dispatch`
- `app/core/Controller.php`
- `app/core/Database.php`
- `app/controllers/EvidenceController.php`
- `compose.yaml`

## 04 · Các phân hệ cùng xoay quanh Engagement

Phân biệt phân hệ nghiệp vụ và chức năng dùng chung

- `database/schema.sql`
- `database/migrations/001_scan_result_queue.sql`
- `database/migrations/002_discovery_items.sql`
- `app/controllers/PentestResultController.php`
- `app/controllers/DiscoveryImportController.php`
- `app/controllers/RemediationController.php`
- `app/controllers/ReportController.php`

## 05 · Môi trường demo và các điểm kiểm soát

Gắn công nghệ và kiểm soát với thành phần triển khai

- `compose.yaml`
- `Dockerfile`
- `scripts/init-db.php`
- `app/views/layouts/main.php`
- `app/middleware/AuthMiddleware.php::handle`
- `app/core/Router.php::dispatch`
- `app/middleware/RoleMiddleware.php`
- `app/helpers/AuditHelper.php`
- `app/helpers/EvidenceCrypto.php`

## 06 · Một yêu cầu phê duyệt đi qua hệ thống

Minh họa đường đi của một yêu cầu quản lý

- `app/core/Router.php::dispatch`
- `app/middleware/AuthMiddleware.php::handle`
- `app/controllers/ApprovalController.php::approve`
- `app/models/ScopeModel.php::setLockedForEngagement`
- `app/helpers/AuditHelper.php::log`

## 07 · Sáu vai trò sử dụng hệ thống

Xác định đủ sáu vai trò trong mã nguồn

- `database/seed.sql (vai trò)`
- `app/controllers/DashboardController.php::index`
- `app/views/partials/sidebar.php`
- `app/controllers/EngagementController.php`
- `app/controllers/RemediationController.php`
- `app/controllers/ReportController.php`

## 08 · Trách nhiệm và quyền quyết định theo vai trò

Giải thích sự phân công trách nhiệm qua từng mốc

- `app/controllers/EngagementController.php`
- `app/controllers/ApprovalController.php`
- `app/controllers/AssignmentController.php`
- `app/controllers/FindingController.php::allowedStatusActions`
- `app/controllers/RemediationController.php::loadContext`
- `app/controllers/ReportController.php`
- `app/controllers/UserController.php`
- `app/controllers/AuditController.php`

## 09 · Ma trận quyền thao tác trên hồ sơ

Phân biệt quyền vai trò và điều kiện hồ sơ

- `app/controllers/EngagementController.php::VIEW_ROLES, submitForApproval, close`
- `app/controllers/ApprovalController.php`
- `app/controllers/AssignmentController.php`
- `app/controllers/ScopeController.php::assertEditable`
- `app/controllers/FindingController.php::allowedStatusActions`
- `app/models/FindingModel.php::visibleFindings`
- `app/controllers/RemediationController.php::loadContext`
- `app/controllers/ReportController.php::view`
- `app/controllers/AuditController.php`

## 10 · Hồ sơ chuyển tay qua các mốc quyết định

Giải thích nội dung bàn giao và trách nhiệm người nhận

- `app/controllers/EngagementController.php::submitForApproval`
- `app/controllers/ApprovalController.php`
- `app/controllers/AssignmentController.php`
- `app/controllers/FindingController.php::allowedStatusActions`
- `app/controllers/RemediationController.php::loadContext`
- `app/controllers/ReportController.php`

## 11 · Vòng đời đợt kiểm thử nội bộ

Giải thích điểm bắt đầu, kết thúc và các vòng lặp chính

- `app/controllers/EngagementController.php::submitForApproval, close`
- `app/controllers/ApprovalController.php`
- `app/controllers/AssignmentController.php::store`
- `app/controllers/FindingController.php::allowedStatusActions`
- `app/controllers/RemediationController.php::store`
- `app/controllers/ReportController.php`

## 12 · Luồng duyệt Scope và giao Engagement

Chỉ rõ ai làm việc gì và ai nhận bàn giao

- `app/controllers/EngagementController.php::submitForApproval`
- `app/models/EngagementModel.php::countActiveScope`
- `app/controllers/ApprovalController.php::approve, reject`
- `app/controllers/AssignmentController.php::store`
- `app/controllers/ScopeController.php::assertEditable`

## 13 · Sáu trạng thái của Engagement

Trình bày đầy đủ các chuyển trạng thái đã triển khai

- `database/schema.sql (CK_engagements_status)`
- `app/controllers/EngagementController.php::store, submitForApproval, close`
- `app/controllers/ApprovalController.php::approve, reject`
- `app/controllers/AssignmentController.php::store`
- `app/controllers/ReportController.php`

## 14 · Tình huống xử lý một Finding đã xác nhận

Kết nối actor, dữ liệu và các điều kiện chuyển trạng thái

- `app/controllers/FindingController.php::editableEngagement, allowedStatusActions`
- `app/controllers/RemediationController.php::store, loadContext, availableOwners`
- `app/controllers/EngagementController.php::close`
- `database/schema.sql (CK_findings_status, CK_remediation_retest)`

## 15 · Kiến trúc, tác nhân và vòng đời hồ sơ

Tóm lược cách ba góc nhìn cùng giải thích hệ thống

- `database/schema.sql`
- `app/core/Router.php::dispatch`
- `app/controllers/EngagementController.php::close`
- `app/controllers/FindingController.php::allowedStatusActions`
- `app/controllers/RemediationController.php::loadContext`
- `app/controllers/ReportController.php`
