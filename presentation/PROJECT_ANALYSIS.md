# Phân tích hệ thống quản lý kiểm thử nội bộ

Phạm vi đối chiếu là mã nguồn tại `b1618e7`. “Có triển khai” nghĩa là có đường xử lý trong mã nguồn và các thành phần liên quan. Tài liệu ghi rõ trường hợp chỉ có thiết kế hoặc chưa xác minh khi chạy.

## Kiến trúc và ranh giới

Ứng dụng web đơn khối theo MVC. Apache phục vụ `public/`. Điểm vào `public/index.php` khởi động session và Router. `AuthMiddleware::handle` làm mới vai trò và trạng thái tài khoản từ CSDL với các yêu cầu được bảo vệ. `Router::dispatch` gọi Controller qua định tuyến theo quy ước và áp dụng POST cùng CSRF cho danh sách hành động thay đổi đã khai báo. Controller dùng RoleMiddleware, Model hoặc PDO trực tiếp, rồi trả PHP View, điều hướng hoặc dữ liệu theo chức năng.

Docker Compose khai báo `web` (PHP 8.3/Apache), `db` (SQL Server 2022 Developer) và `init` (khởi tạo một lần). PHP dùng PDO_SQLSRV và ODBC 18. Bootstrap, Chart.js và thư viện giao diện được tải từ CDN. Dữ liệu quan hệ lưu trong SQL Server. Bằng chứng mới được mã hóa khi ghi và có metadata trong CSDL. Web lưu tệp bằng chứng trong volume ngoài document root. AuditHelper ghi các sự kiện được gọi tại từng nghiệp vụ. Bootstrap từ chối quyền UPDATE/DELETE audit log với tài khoản CSDL của ứng dụng.

| Phân hệ | Trách nhiệm | Đối tượng dữ liệu |
| --- | --- | --- |
| Kế hoạch | Tạo hồ sơ, ngày, phòng ban và giới hạn phạm vi | engagements, scope_items |
| Duyệt và phân công | Quyết định, khóa Scope và giao người thực hiện | engagement_approvals, pentester_assignments |
| Ghi nhận | Bản nháp thủ công, nhập kết quả đã có và hồ sơ Discovery riêng | findings, scan_result_queue, discovery_items |
| Evidence | Kiểm tra quyền, lưu metadata và phục vụ tệp | evidence và kho tệp |
| Khắc phục và retest | Giao xử lý, lưu kết quả kiểm tra lại, trả hoặc đóng Finding | remediations, findings |
| Báo cáo | Tổng hợp Finding trên web, in hoặc lưu PDF từ trình duyệt | Truy vấn engagements, findings và evidence |
| Quản trị | Tài khoản, vai trò, dashboard và nhật ký | roles, users, audit_logs |

Engagement là nút trung tâm. Scope, quyết định, phân công và Finding tham chiếu Engagement. Finding liên kết một mục Scope, người báo cáo và các tệp bằng chứng. Remediation liên kết Finding và Asset Owner. Trường phòng ban là văn bản. Bảng `reports` có trong schema, còn luồng báo cáo hiện tại dựng nội dung bằng truy vấn trực tiếp. Mô-đun quét riêng có mặt trong mã. Sơ đồ dùng luồng ghi nhận từ tệp làm nhánh phụ của nghiệp vụ quản lý. Khả năng thực thi tích hợp của mô-đun quét chưa được xác minh.

## Vai trò và quy tắc quyền

| Vai trò | Quyền theo mã hiện tại | Điều kiện đáng chú ý |
| --- | --- | --- |
| ADMIN | Quản lý tài khoản, dashboard và đọc audit | Engagement và các phân hệ nghiệp vụ có danh sách vai trò riêng |
| PROJECT_MANAGER | Tạo/sửa/gửi Engagement, sửa Scope, phân công và xử lý Finding | Sửa/gửi theo trạng thái. Sửa Scope còn yêu cầu chưa khóa. Xác nhận Finding, giao khắc phục, xem chi tiết báo cáo và đóng Engagement theo người tạo hồ sơ |
| APPROVER | Duyệt hoặc từ chối Engagement, chốt hoặc trả Finding sau PASS | Duyệt chỉ ở PENDING_APPROVAL. Màn hình Finding lọc theo quyết định APPROVED của chính Approver. Hàm tính thao tác ghi khắc phục kiểm tra vai trò, trạng thái và PASS |
| PENTESTER | Nhập kết quả, lập/nộp Finding, tải bằng chứng và ghi retest | Cần phân công và Engagement hoạt động cho tạo/nộp/ghi retest. Chỉnh nháp, nộp, tải lên nháp và retest cần khớp người báo cáo theo thao tác |
| ASSET_OWNER | Xem Finding được giao, báo đã khắc phục | Cần là Asset Owner trên bản ghi Remediation. PM chỉ giao cho tài khoản ACTIVE cùng phòng ban |
| STAKEHOLDER | Xem Engagement và số liệu báo cáo | Chi tiết Finding và Evidence trong báo cáo dành cho PM tạo hồ sơ |

Danh sách và chi tiết Engagement kiểm tra vai trò, với năm vai trò nghiệp vụ và không có bộ lọc đối tượng tương ứng trên truy vấn chính. Với Finding, `FindingModel::visibleFindings` có bộ lọc riêng cho PM tạo Engagement, Pentester được phân công, Asset Owner được chỉ định, và Approver đã duyệt. Các vai trò khác bị loại khỏi danh sách này. Pentester được phân công xem nháp của chính mình, các vai trò còn lại thấy Finding đã qua nháp nếu thỏa bộ lọc tương ứng. Scene trên slide là sơ đồ minh họa, dùng dữ liệu giả định và điều kiện nghiệp vụ trích từ mã.

## Chuyển trạng thái Engagement

| Từ | Sang | Hành động và điều kiện |
| --- | --- | --- |
| Khởi tạo | DRAFT | PM lưu Engagement hợp lệ |
| DRAFT hoặc REJECTED | PENDING_APPROVAL | PM gửi, có ít nhất một Scope không bị loại trừ |
| PENDING_APPROVAL | APPROVED | Approver duyệt, khóa Scope, lưu quyết định và audit |
| PENDING_APPROVAL | REJECTED | Approver từ chối, bắt buộc lý do và mở khóa Scope để sửa |
| APPROVED | IN_PROGRESS | PM tạo được ít nhất một phân công mới |
| APPROVED hoặc IN_PROGRESS | CLOSED | PM tạo Engagement đóng khi không còn Finding ở ngoài CLOSED hoặc FALSE_POSITIVE. Hồ sơ chưa có Finding cũng thỏa điều kiện này |

## Chuyển trạng thái Finding

| Từ | Sang | Hành động và điều kiện |
| --- | --- | --- |
| Khởi tạo | DRAFT | Pentester được phân công ghi nhận trong Scope phù hợp, thủ công hoặc từ luồng nhập |
| DRAFT | SUBMITTED | Pentester được phân công và là người báo cáo gửi |
| SUBMITTED | CONFIRMED hoặc FALSE_POSITIVE | PM tạo Engagement xác nhận hoặc đánh dấu báo nhầm |
| CONFIRMED | REMEDIATION | PM tạo Engagement giao Asset Owner ACTIVE cùng phòng ban |
| REMEDIATION hoặc REOPENED | READY_FOR_RETEST | Asset Owner được giao ghi đã xử lý. Hệ thống xóa kết quả retest trước đó |
| READY_FOR_RETEST | READY_FOR_RETEST | Pentester báo cáo và còn được phân công ghi PASS. Kết quả nằm trên Remediation |
| READY_FOR_RETEST | REOPENED | Pentester báo cáo và được phân công ghi FAIL, hoặc Approver trả lại sau PASS |
| READY_FOR_RETEST | CLOSED | Approver đóng sau PASS |

Các thao tác ghi vòng khắc phục yêu cầu Engagement ở APPROVED hoặc IN_PROGRESS. Nhánh hoạt động trên Finding đã xác nhận dùng giao dịch. Báo cáo là chức năng đọc độc lập. Danh sách báo cáo lọc IN_PROGRESS và CLOSED, trong khi action xem chi tiết báo cáo kiểm tra Engagement tồn tại và quyền vai trò nhưng không dùng bộ lọc trạng thái của danh sách.

## Chênh lệch tài liệu và giới hạn

- README mô tả Phase 2 và hiện ghi Findings, Evidence, remediation/retest, đóng Engagement và Reports chưa hoàn tất. Mã hiện có Controller, View và logic cho các luồng này. In/xuất PDF là chức năng của trình duyệt. Báo cáo lưu định kỳ hoặc tệp do máy chủ tạo chỉ có thể được xem là chưa được chứng minh.
- Scope, gửi duyệt và phân công dùng điều kiện vai trò/trạng thái theo action. Quyền theo người tạo xuất hiện ở những thao tác cụ thể. Giao diện phân công lọc Pentester, còn action lưu không xác minh đầy đủ vai trò/trạng thái người được chọn. Gỡ phân công kiểm tra vai trò PM và phân công tồn tại.
- Phê duyệt cập nhật trạng thái, Scope và quyết định qua các lệnh riêng. Luồng xem và luồng cập nhật khắc phục cũng có điều kiện khác nhau. Các sơ đồ diễn giải đường đi qua giao diện; bảng trên mô tả phạm vi kiểm tra từ mã.
- Schema có giá trị `RISK_ACCEPTED` cho bảng Remediation. Luồng hiện tại không cung cấp hành động chuyển đến giá trị này, vì vậy nó không xuất hiện như một bước triển khai trong slide.
- Đối chiếu tĩnh gồm Controller, Model, Router, View, middleware, cấu hình và schema/migrations. `tests/run.php` chứa kiểm tra bộ đọc kết quả và bộ so khớp Scope. `scripts/smoke-test.php` chứa kiểm tra các màn hình và lớp bảo vệ cơ bản. Docker daemon trả lỗi quyền truy cập và PHP CLI không có trên PATH trong phiên này. Chưa chạy kiểm tra tích hợp hoặc chụp ứng dụng đang chạy.
