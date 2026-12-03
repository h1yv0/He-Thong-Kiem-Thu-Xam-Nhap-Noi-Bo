# Kịch bản 15 slide

## 01 · HỆ THỐNG QUẢN LÝ KIỂM THỬ NỘI BỘ

Giới thiệu phạm vi bảo vệ đồ án. Bìa navy với nét vẽ mô-đun dạng bản thiết kế.

Mở đầu bằng câu hỏi ai có quyền cho phép một đợt kiểm thử bắt đầu và ai xác nhận công việc đã hoàn tất. Trong phần trình bày này, Engagement là hồ sơ của một đợt kiểm thử nội bộ. Từ hồ sơ đó, chúng ta sẽ lần lượt xem hệ thống lưu gì, ai chịu trách nhiệm ở từng bước và điều kiện nào làm thay đổi trạng thái. Các sơ đồ mô tả hành vi đọc được từ mã nguồn của phiên bản hiện tại.

- `README.md`
- `app/controllers/EngagementController.php`
- `database/schema.sql`

## 02 · Phạm vi của hệ thống quản lý kiểm thử

Định vị ứng dụng trong bộ phận an ninh mạng. Sơ đồ ngữ cảnh với ranh giới ứng dụng và các bên sử dụng.

Tình huống của đồ án là một bộ phận an ninh mạng cần theo dõi các đợt kiểm thử cho những phòng ban trong doanh nghiệp. Engagement lưu kế hoạch, phạm vi và lịch sử quyết định. Pentester ghi nhận Finding, Asset Owner cập nhật khắc phục và các bên có quyền đọc báo cáo ở mức phù hợp. Nhóm có thể đưa dữ liệu kết quả vào hồ sơ. Khi đọc các sơ đồ tiếp theo, hãy phân biệt chức năng bên trong ứng dụng với tài sản kiểm thử và dữ liệu nguồn bên ngoài.

- `README.md`
- `app/controllers/EngagementController.php::show`
- `app/controllers/PentestResultController.php`
- `app/controllers/ReportController.php`

## 03 · Kiến trúc ứng dụng web PHP theo MVC

Giải thích các tầng và đường đi của yêu cầu. Kiến trúc logic theo bốn tầng và hai nhánh lưu trữ.

Trình duyệt gửi yêu cầu tới điểm vào của ứng dụng. Router thực hiện kiểm tra chung rồi chuyển yêu cầu tới Controller tương ứng. Controller áp dụng điều kiện vai trò và điều kiện nghiệp vụ, sau đó sử dụng Model hoặc truy vấn PDO trực tiếp tùy tác vụ. Giao diện lấy dữ liệu từ ứng dụng để dựng trang HTML. SQL Server lưu hồ sơ quan hệ và metadata của bằng chứng, còn tệp bằng chứng đi qua một đường lưu riêng ở máy chủ. Đây là các thành phần của cùng một ứng dụng web.

- `public/index.php`
- `app/core/Router.php::dispatch`
- `app/core/Controller.php`
- `app/core/Database.php`
- `app/controllers/EvidenceController.php`
- `compose.yaml`

## 04 · Các phân hệ cùng xoay quanh Engagement

Phân biệt phân hệ nghiệp vụ và chức năng dùng chung. Bản đồ phân hệ nghiệp vụ với hai nhánh kết quả và dịch vụ dùng chung.

Engagement là đối tượng kết nối các phân hệ. Kế hoạch giữ các mục Scope, quyết định phê duyệt và danh sách phân công. Khâu ghi nhận có thể tạo Finding thủ công hoặc đưa kết quả tệp phù hợp vào bản nháp. Discovery có luồng ghi nhận riêng. Evidence liên kết với Finding và lưu tệp riêng. Sau xác nhận, Finding có thể mở hồ sơ Remediation. Báo cáo nhóm các Finding đã qua trạng thái nháp và giới hạn chi tiết theo quyền. Tài khoản, dashboard theo vai trò và audit hỗ trợ toàn bộ ứng dụng.

- `database/schema.sql`
- `database/migrations/001_scan_result_queue.sql`
- `database/migrations/002_discovery_items.sql`
- `app/controllers/PentestResultController.php`
- `app/controllers/DiscoveryImportController.php`
- `app/controllers/RemediationController.php`
- `app/controllers/ReportController.php`

## 05 · Môi trường demo và các điểm kiểm soát

Gắn công nghệ và kiểm soát với thành phần triển khai. Sơ đồ container với đường truy cập web và lưu trữ.

Trong cấu hình demo, web sử dụng PHP 8.3 trên Apache. Giao diện dùng PHP View cùng Bootstrap và Chart.js. Dịch vụ init chờ SQL Server sẵn sàng, sau đó chuẩn bị dữ liệu và tài khoản ứng dụng. Các yêu cầu được bảo vệ đi qua kiểm tra session và trạng thái tài khoản. Router kiểm tra POST và CSRF cho các hành động thay đổi đã khai báo, còn Controller áp dụng RBAC và các điều kiện hồ sơ. SQL Server lưu audit log. Kho bằng chứng nằm ngoài thư mục public và tệp mới được mã hóa khi lưu.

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

Minh họa đường đi của một yêu cầu quản lý. Sequence diagram với bốn lifeline và nhánh khi trạng thái đã đổi.

Khi Approver chọn duyệt, trình duyệt gửi yêu cầu POST có mã CSRF. Router và middleware xử lý lớp kiểm tra chung. Controller tiếp tục kiểm tra vai trò Approver, tìm Engagement và xác nhận trạng thái vẫn là PENDING_APPROVAL. Nếu điều kiện đúng, ứng dụng đổi trạng thái, khóa Scope, lưu quyết định rồi ghi audit log. Sau đó trình duyệt được điều hướng về danh sách phê duyệt. Nếu trạng thái đã đổi, hệ thống trả thông báo. Mã hiện tại thực hiện chuỗi ghi của thao tác duyệt qua các lời gọi riêng.

- `app/core/Router.php::dispatch`
- `app/middleware/AuthMiddleware.php::handle`
- `app/controllers/ApprovalController.php::approve`
- `app/models/ScopeModel.php::setLockedForEngagement`
- `app/helpers/AuditHelper.php::log`

## 07 · Sáu vai trò sử dụng hệ thống

Xác định đủ sáu vai trò trong mã nguồn. Sơ đồ tác nhân 3–3 kết nối với một hệ thống.

Cơ sở dữ liệu định nghĩa sáu mã vai trò. PM điều phối hồ sơ. Approver quyết định phê duyệt và xử lý bước chốt Finding sau retest. Pentester ghi nhận và kiểm tra lại. Asset Owner chịu trách nhiệm xử lý Finding được giao. Stakeholder đọc báo cáo tổng hợp và theo dõi qua dashboard. Admin quản lý tài khoản và nhật ký. Các nhóm trên hình diễn tả cách sử dụng ứng dụng. Quyền ở mức hồ sơ thay đổi theo từng chức năng, vì vậy sơ đồ tác nhân cần được đọc cùng ma trận ở phần sau.

- `database/seed.sql (vai trò)`
- `app/controllers/DashboardController.php::index`
- `app/views/partials/sidebar.php`
- `app/controllers/EngagementController.php`
- `app/controllers/RemediationController.php`
- `app/controllers/ReportController.php`

## 08 · Trách nhiệm và quyền quyết định theo vai trò

Giải thích sự phân công trách nhiệm qua từng mốc. Bảng đối chiếu vai trò, trách nhiệm và quyết định.

Quyết định phê duyệt Engagement và quyết định xác nhận Finding thuộc hai vai trò khác nhau. PM lập kế hoạch, điều phối và xác nhận Finding của hồ sơ mình tạo. Approver quyết định cho phép tiến hành và chốt Finding đủ điều kiện sau retest. Pentester có trách nhiệm lập hồ sơ kết quả và ghi nhận PASS hoặc FAIL cho Finding phù hợp. Asset Owner báo đã khắc phục theo phân công. Phần báo cáo giúp Stakeholder theo dõi kết quả, còn Admin quản trị tài khoản và xem dấu vết thao tác.

- `app/controllers/EngagementController.php`
- `app/controllers/ApprovalController.php`
- `app/controllers/AssignmentController.php`
- `app/controllers/FindingController.php::allowedStatusActions`
- `app/controllers/RemediationController.php::loadContext`
- `app/controllers/ReportController.php`
- `app/controllers/UserController.php`
- `app/controllers/AuditController.php`

## 09 · Ma trận quyền thao tác trên hồ sơ

Phân biệt quyền vai trò và điều kiện hồ sơ. Bảng PowerPoint gốc dùng ba ký hiệu quyền.

Đọc hàng xem Engagement trước. Controller hiện cho năm vai trò nghiệp vụ xem danh sách và chi tiết ở cấp vai trò. Các truy vấn Finding và chi tiết báo cáo dùng điều kiện chặt hơn theo đối tượng. PM có thể sửa hoặc gửi duyệt theo trạng thái, còn xác nhận Finding và đóng Engagement đòi hỏi PM là người tạo Engagement. Pentester cần được phân công và có điều kiện tác giả theo thao tác. Asset Owner chỉ báo đã sửa khi được giao. Approver quyết định sau PASS. Quyền hiện màn hình và điều kiện của thao tác ghi được mô tả chi tiết trong tài liệu phân tích.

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

Giải thích nội dung bàn giao và trách nhiệm người nhận. Hai dải bàn giao chạy từ trái sang phải.

Bắt đầu từ dòng trên. PM gửi một gói gồm kế hoạch và Scope cho Approver. Khi có quyết định duyệt, PM nhận lại hồ sơ cùng phạm vi đã khóa để phân công Pentester. Dòng dưới bắt đầu bằng Finding đã nộp. PM xác nhận và chuyển việc cho Asset Owner. Khi Asset Owner báo đã sửa, Pentester đã báo cáo và còn được phân công cập nhật kết quả kiểm tra lại. Nếu PASS, hồ sơ có thể chuyển sang quyết định của Approver. Stakeholder tiếp cận kết quả ở màn hình báo cáo. Admin theo dõi nhật ký riêng.

- `app/controllers/EngagementController.php::submitForApproval`
- `app/controllers/ApprovalController.php`
- `app/controllers/AssignmentController.php`
- `app/controllers/FindingController.php::allowedStatusActions`
- `app/controllers/RemediationController.php::loadContext`
- `app/controllers/ReportController.php`

## 11 · Vòng đời đợt kiểm thử nội bộ

Giải thích điểm bắt đầu, kết thúc và các vòng lặp chính. Luồng năm mốc với hai điều kiện quay lại.

Bắt đầu bằng bản nháp cùng ít nhất một mục Scope không bị loại trừ. Phê duyệt khóa phạm vi. Sau phân công thành công đầu tiên trên hồ sơ đã duyệt, Engagement chuyển sang IN_PROGRESS. Finding đã xác nhận có thể đi qua khắc phục, kiểm tra lại và quyết định đóng của Approver. Nếu kiểm tra lại FAIL hoặc Approver trả hồ sơ sau PASS, Asset Owner có thể xử lý tiếp. Đóng Engagement là một quyết định riêng của PM tạo hồ sơ. Câu truy vấn cũng cho phép đóng ở APPROVED nếu đáp ứng điều kiện Finding, kể cả khi chưa có Finding nào.

- `app/controllers/EngagementController.php::submitForApproval, close`
- `app/controllers/ApprovalController.php`
- `app/controllers/AssignmentController.php::store`
- `app/controllers/FindingController.php::allowedStatusActions`
- `app/controllers/RemediationController.php::store`
- `app/controllers/ReportController.php`

## 12 · Luồng duyệt Scope và giao Engagement

Chỉ rõ ai làm việc gì và ai nhận bàn giao. Swimlane bốn làn, một quyết định duyệt và đường gửi lại.

Đi theo các mũi tên từ làn PM. PM tạo hoặc cập nhật hồ sơ và thêm Scope. Khi gửi, ứng dụng yêu cầu ít nhất một mục không bị loại trừ rồi đặt trạng thái chờ duyệt. Approver chọn một trong hai nhánh. Nếu từ chối, hồ sơ quay lại PM với lý do và Scope có thể sửa. Nếu duyệt, hệ thống ghi quyết định và khóa Scope. PM phân công sau khi hồ sơ đã được duyệt. Sơ đồ dừng ở thời điểm Pentester nhận việc, sau đó việc xử lý Finding được minh họa qua tình huống ở slide 14.

- `app/controllers/EngagementController.php::submitForApproval`
- `app/models/EngagementModel.php::countActiveScope`
- `app/controllers/ApprovalController.php::approve, reject`
- `app/controllers/AssignmentController.php::store`
- `app/controllers/ScopeController.php::assertEditable`

## 13 · Sáu trạng thái của Engagement

Trình bày đầy đủ các chuyển trạng thái đã triển khai. Sơ đồ trạng thái với nhánh gửi lại và hai điểm có thể đóng.

DRAFT là trạng thái khi PM tạo hồ sơ. Từ DRAFT hoặc REJECTED, PM có thể gửi duyệt nếu hồ sơ có Scope tham gia kiểm thử. Approver chỉ quyết định trên hồ sơ đang chờ. Phân công thành công chuyển hồ sơ đã duyệt sang IN_PROGRESS. Hai đường sang CLOSED thể hiện rằng PM tạo hồ sơ có thể đóng từ APPROVED hoặc IN_PROGRESS. Điều kiện chung là không còn Finding ở ngoài hai trạng thái kết thúc. REJECTED vẫn là trạng thái có thể chỉnh sửa và gửi lại. Báo cáo là một màn hình riêng, nên việc xem báo cáo không thay đổi vòng đời.

- `database/schema.sql (CK_engagements_status)`
- `app/controllers/EngagementController.php::store, submitForApproval, close`
- `app/controllers/ApprovalController.php::approve, reject`
- `app/controllers/AssignmentController.php::store`
- `app/controllers/ReportController.php`

## 14 · Tình huống xử lý một Finding đã xác nhận

Kết nối actor, dữ liệu và các điều kiện chuyển trạng thái. Sơ đồ trạng thái Finding với nhánh retest và xử lý lại.

Giả sử Pentester phát hiện một vấn đề trong phạm vi đã duyệt. Người báo cáo lưu nháp và nộp cho PM đã tạo Engagement. PM có thể đánh dấu báo nhầm. Trong nhánh xác nhận, PM giao sửa cho Asset Owner đang hoạt động thuộc đúng phòng ban. Khi báo đã sửa, Finding chuyển READY_FOR_RETEST. PASS được lưu ở bản ghi Remediation và Finding giữ nguyên trạng thái đó để chờ Approver. FAIL hoặc quyết định trả lại chuyển Finding sang REOPENED. Nếu Approver đóng Finding và toàn bộ Finding khác đã kết thúc, PM có thể thực hiện bước đóng Engagement.

- `app/controllers/FindingController.php::editableEngagement, allowedStatusActions`
- `app/controllers/RemediationController.php::store, loadContext, availableOwners`
- `app/controllers/EngagementController.php::close`
- `database/schema.sql (CK_findings_status, CK_remediation_retest)`

## 15 · Kiến trúc, tác nhân và vòng đời hồ sơ

Tóm lược cách ba góc nhìn cùng giải thích hệ thống. Ba tầng liên kết trên một hồ sơ Engagement.

Nhìn lại một lần theo ba góc. Về kiến trúc, ứng dụng PHP gom hồ sơ quan hệ trong SQL Server và quản lý tệp bằng chứng qua luồng riêng. Về tác nhân, mỗi quyết định có trách nhiệm rõ và quyền cụ thể còn phụ thuộc trạng thái hoặc quan hệ với hồ sơ. Về quy trình, trạng thái và dữ liệu bàn giao cho biết việc gì đã hoàn tất và bước nào được phép tiếp tục. Có thể dùng sơ đồ trạng thái để giải thích vì sao một hành động hợp lệ ở thời điểm này nhưng bị chặn ở thời điểm khác.

- `database/schema.sql`
- `app/core/Router.php::dispatch`
- `app/controllers/EngagementController.php::close`
- `app/controllers/FindingController.php::allowedStatusActions`
- `app/controllers/RemediationController.php::loadContext`
- `app/controllers/ReportController.php`
