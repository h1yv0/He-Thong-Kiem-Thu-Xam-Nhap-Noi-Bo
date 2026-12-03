const { C, S, W, M, slide, txt, rect, line, path, node, tag, band, rowTable } = require('./design.cjs');

const arch = 'I  KIẾN TRÚC';
const actors = 'II  TÁC NHÂN VÀ QUYỀN';
const flow = 'III  QUY TRÌNH NGHIỆP VỤ';
const ec = 'app/controllers/EngagementController.php';
const ac = 'app/controllers/ApprovalController.php';
const asc = 'app/controllers/AssignmentController.php';
const fc = 'app/controllers/FindingController.php';
const rc = 'app/controllers/RemediationController.php';
const rep = 'app/controllers/ReportController.php';
const fm = 'app/models/FindingModel.php';
const schema = 'database/schema.sql';
const color = (fill, stroke = fill, fg) => ({ fill, stroke, fg });
const ok = color(C.mint, '99F6E4', C.deepTeal);
const no = color(C.paleRed, 'FECACA', C.deepRed);
const wait = color(C.paleAmber, 'FDE68A', C.deepAmber);
const info = color(C.pale, 'BAE6FD', C.deepBlue);

// 01 — Cover
{
  const s = slide('', 'HỆ THỐNG QUẢN LÝ KIỂM THỬ NỘI BỘ', '', {
    cover: true, dark: true, visual: 'Bìa navy với nét vẽ mô-đun dạng bản thiết kế',
    objective: 'Giới thiệu phạm vi bảo vệ đồ án',
    notes: ['Mở đầu bằng câu hỏi ai có quyền cho phép một đợt kiểm thử bắt đầu và ai xác nhận công việc đã hoàn tất. Trong phần trình bày này, Engagement là hồ sơ của một đợt kiểm thử nội bộ. Từ hồ sơ đó, chúng ta sẽ lần lượt xem hệ thống lưu gì, ai chịu trách nhiệm ở từng bước và điều kiện nào làm thay đổi trạng thái. Các sơ đồ mô tả hành vi đọc được từ mã nguồn của phiên bản hiện tại.'],
    sources: ['README.md', ec, schema],
  });
  for (let x = 8.02; x <= 12.64; x += .46) line(s, x, 1.05, x, 6.49, { color: '1B2B40', width: .6 });
  for (let y = 1.05; y <= 6.5; y += .46) line(s, 8.02, y, 12.64, y, { color: '1B2B40', width: .6 });
  path(s, [[10.25,2.37],[10.25,2.82],[11.62,2.82],[11.62,3.39]], { color: C.blue });
  path(s, [[11.62,4.14],[11.62,4.61],[9.44,4.61],[9.44,5.12]], { color: C.teal });
  rect(s, 9.55, 1.64, 1.4, .72, C.surface, C.blue);
  rect(s, 10.63, 3.39, 1.98, .75, C.surface, C.blue);
  rect(s, 8.61, 5.12, 1.66, .75, C.surface, C.teal);
  line(s, .62, 2.12, 1.45, 2.12, { color: C.blue, width: 2.8 });
  txt(s, 'HỆ THỐNG QUẢN LÝ\nKIỂM THỬ NỘI BỘ', .6, 2.44, 7.36, 1.63, { size: 43, bold: true, objectName: 'Title' });
  txt(s, 'Internal Security Testing Management System', .62, 4.29, 7.2, .38, { size: 19, objectName: 'Subtitle' });
  txt(s, 'System Analysis & Design', .62, 5.72, 7, .34, { size: 16, color: C.muted });
}

// 02 — Context
{
  const s = slide('TỔNG QUAN', 'Phạm vi của hệ thống quản lý kiểm thử', 'Hồ sơ Engagement tập hợp phạm vi, quyết định và kết quả của một đợt kiểm thử', {
    dark: true, visual: 'Sơ đồ ngữ cảnh với ranh giới ứng dụng và các bên sử dụng',
    objective: 'Định vị ứng dụng trong bộ phận an ninh mạng',
    notes: ['Tình huống của đồ án là một bộ phận an ninh mạng cần theo dõi các đợt kiểm thử cho những phòng ban trong doanh nghiệp. Engagement lưu kế hoạch, phạm vi và lịch sử quyết định. Pentester ghi nhận Finding, Asset Owner cập nhật khắc phục và các bên có quyền đọc báo cáo ở mức phù hợp. Nhóm có thể đưa dữ liệu kết quả vào hồ sơ. Khi đọc các sơ đồ tiếp theo, hãy phân biệt chức năng bên trong ứng dụng với tài sản kiểm thử và dữ liệu nguồn bên ngoài.'],
    sources: ['README.md', ec + '::show', 'app/controllers/PentestResultController.php', rep],
  });
  tag(s, 'NGƯỜI DÙNG NỘI BỘ', .6, 2.37, 2.57);
  tag(s, 'DỮ LIỆU BÊN NGOÀI', 10.12, 2.37, 2.61);
  rect(s, 3.82, 2.31, 5.67, 3.58, C.panel, '35556C', { dash: 'dash' });
  tag(s, 'RANH GIỚI ỨNG DỤNG', 4.08, 2.55, 5, { align: 'center' });
  node(s, 4.32, 3.03, 4.67, 1.3, 'Quản lý đợt kiểm thử', 'Kế hoạch, Finding và báo cáo');
  node(s, 4.32, 4.59, 4.67, .85, 'Quản trị tài khoản và nhật ký');
  node(s, .6, 2.94, 2.62, 1.04, 'Nhóm nghiệp vụ', 'Lập kế hoạch và xử lý');
  node(s, .6, 4.51, 2.62, 1.04, 'Admin', 'Tài khoản và nhật ký');
  node(s, 10.12, 3.51, 2.61, 1.25, 'Tệp kết quả', 'Nhập khi cần');
  path(s, [[3.22,3.46],[4.32,3.46]], { color: C.blue });
  path(s, [[3.22,5.03],[4.32,5.03]], { color: C.blue });
  path(s, [[10.12,4.14],[9.75,4.14],[9.75,3.68],[8.99,3.68]], { color: C.teal });
  band(s, 'Ba góc nhìn: kiến trúc hệ thống, tác nhân và quyền, quy trình nghiệp vụ');
}

// 03 — Logical architecture
{
  const s = slide(arch, 'Kiến trúc ứng dụng web PHP theo MVC', 'Một điểm vào phục vụ giao diện, xử lý nghiệp vụ và truy cập dữ liệu', {
    visual: 'Kiến trúc logic theo bốn tầng và hai nhánh lưu trữ',
    objective: 'Giải thích các tầng và đường đi của yêu cầu',
    notes: ['Trình duyệt gửi yêu cầu tới điểm vào của ứng dụng. Router thực hiện kiểm tra chung rồi chuyển yêu cầu tới Controller tương ứng. Controller áp dụng điều kiện vai trò và điều kiện nghiệp vụ, sau đó sử dụng Model hoặc truy vấn PDO trực tiếp tùy tác vụ. Giao diện lấy dữ liệu từ ứng dụng để dựng trang HTML. SQL Server lưu hồ sơ quan hệ và metadata của bằng chứng, còn tệp bằng chứng đi qua một đường lưu riêng ở máy chủ. Đây là các thành phần của cùng một ứng dụng web.'],
    sources: ['public/index.php', 'app/core/Router.php::dispatch', 'app/core/Controller.php', 'app/core/Database.php', 'app/controllers/EvidenceController.php', 'compose.yaml'],
  });
  const layers = [
    ['TƯƠNG TÁC', 'Trình duyệt', 'Gửi yêu cầu và nhận HTML'],
    ['ĐIỂM VÀO', 'Apache và Router PHP', 'Session, định tuyến và CSRF'],
    ['NGHIỆP VỤ', 'Controller, Model và PHP View', 'Vai trò, điều kiện nghiệp vụ và giao diện'],
  ];
  layers.forEach(([label, title, sub], i) => {
    const y = 2.08 + i*1.02;
    tag(s, label, .61, y+.23, 2.47);
    node(s, 2.92, y, 9.81, .78, title, sub);
    if (i < 2) path(s, [[7.82,y+.78],[7.82,y+1.02]], { color: C.deepBlue });
  });
  tag(s, 'LƯU TRỮ', .61, 5.48, 2.17);
  node(s, 2.92, 5.17, 4.75, 1.04, 'SQL Server', 'Hồ sơ, quyết định và metadata', info);
  node(s, 7.97, 5.17, 4.76, 1.04, 'Kho tệp bằng chứng', 'Tệp mã hóa ngoài web root', ok);
  path(s, [[5.29,4.9],[5.29,5.17]], { color: C.deepBlue });
  path(s, [[10.35,4.9],[10.35,5.17]], { color: C.deepTeal });
}

// 04 — Modules
{
  const s = slide(arch, 'Các phân hệ cùng xoay quanh Engagement', 'Scope và phân công kiểm soát đầu vào. Báo cáo tổng hợp dữ liệu Finding', {
    visual: 'Bản đồ phân hệ nghiệp vụ với hai nhánh kết quả và dịch vụ dùng chung',
    objective: 'Phân biệt phân hệ nghiệp vụ và chức năng dùng chung',
    notes: ['Engagement là đối tượng kết nối các phân hệ. Kế hoạch giữ các mục Scope, quyết định phê duyệt và danh sách phân công. Khâu ghi nhận có thể tạo Finding thủ công hoặc đưa kết quả tệp phù hợp vào bản nháp. Discovery có luồng ghi nhận riêng. Evidence liên kết với Finding và lưu tệp riêng. Sau xác nhận, Finding có thể mở hồ sơ Remediation. Báo cáo nhóm các Finding đã qua trạng thái nháp và giới hạn chi tiết theo quyền. Tài khoản, dashboard theo vai trò và audit hỗ trợ toàn bộ ứng dụng.'],
    sources: [schema, 'database/migrations/001_scan_result_queue.sql', 'database/migrations/002_discovery_items.sql', 'app/controllers/PentestResultController.php', 'app/controllers/DiscoveryImportController.php', rc, rep],
  });
  tag(s, 'NGHIỆP VỤ', .61, 2.10, 2.95);
  const items = [
    ['Engagement', 'Kế hoạch, Scope\nvà phân công'],
    ['Phê duyệt', 'Quyết định\nvà khóa Scope'],
    ['Finding', 'Ghi nhận, đối chiếu\nvà bằng chứng'],
    ['Khắc phục', 'Giao xử lý, retest\nvà quyết định đóng'],
  ];
  items.forEach(([a,b], i) => {
    const x=.6+i*3.14;
    node(s,x,2.58,2.71,1.25,a,b,i===2 ? info : {});
    if (i<3) path(s,[[x+2.71,3.2],[x+3.14,3.2]],{color:C.deepBlue});
  });
  node(s,.6,4.38,3.62,1.02,'Kết quả kiểm thử','Nhập tệp và ghi nhận Discovery');
  node(s,5.08,4.38,3.58,1.02,'Evidence','Tệp và metadata của Finding');
  node(s,9.52,4.38,3.21,1.02,'Báo cáo','Tổng hợp Finding');
  path(s,[[2.41,4.38],[2.41,4.09],[7.21,4.09],[7.21,3.83]],{color:C.deepBlue});
  path(s,[[7.68,3.83],[7.68,4.38]],{color:C.deepBlue});
  path(s,[[8.18,3.83],[8.18,4.08],[11.12,4.08],[11.12,4.38]],{color:C.deepBlue});
  band(s,'Dùng chung trong ứng dụng: xác thực, tài khoản, dashboard theo vai trò và audit log');
}

// 05 — Deployment
{
  const s = slide(arch, 'Môi trường demo và các điểm kiểm soát', 'Docker Compose khai báo web, cơ sở dữ liệu và tiến trình khởi tạo chạy một lần', {
    dark: true, visual: 'Sơ đồ container với đường truy cập web và lưu trữ',
    objective: 'Gắn công nghệ và kiểm soát với thành phần triển khai',
    notes: ['Trong cấu hình demo, web sử dụng PHP 8.3 trên Apache. Giao diện dùng PHP View cùng Bootstrap và Chart.js. Dịch vụ init chờ SQL Server sẵn sàng, sau đó chuẩn bị dữ liệu và tài khoản ứng dụng. Các yêu cầu được bảo vệ đi qua kiểm tra session và trạng thái tài khoản. Router kiểm tra POST và CSRF cho các hành động thay đổi đã khai báo, còn Controller áp dụng RBAC và các điều kiện hồ sơ. SQL Server lưu audit log. Kho bằng chứng nằm ngoài thư mục public và tệp mới được mã hóa khi lưu.'],
    sources: ['compose.yaml', 'Dockerfile', 'scripts/init-db.php', 'app/views/layouts/main.php', 'app/middleware/AuthMiddleware.php::handle', 'app/core/Router.php::dispatch', 'app/middleware/RoleMiddleware.php', 'app/helpers/AuditHelper.php', 'app/helpers/EvidenceCrypto.php'],
  });
  node(s,.6,3.17,2.39,1.23,'Trình duyệt','HTML, Bootstrap, JS');
  rect(s,3.75,2.22,8.98,3.65,C.panel,'35556C',{dash:'dash'});
  tag(s,'DOCKER COMPOSE',4.01,2.42,8.44);
  node(s,4.01,3.0,3.82,1.61,'web · PHP 8.3 / Apache','Session, CSRF và RBAC',{subSize:15});
  node(s,9.13,2.78,3.27,.76,'init · Bootstrap');
  node(s,9.13,3.77,3.27,.76,'db · SQL Server 2022');
  node(s,9.13,4.77,3.27,.76,'Kho bằng chứng mã hóa','',{size:15});
  path(s,[[2.99,3.78],[4.01,3.78]],{color:C.blue});
  tag(s,'HTTP',3.08,3.4,.61,{size:11});
  path(s,[[7.83,4.15],[9.13,4.15]],{color:C.blue});
  tag(s,'PDO_SQLSRV',7.9,3.78,1.18,{size:11,align:'center'});
  path(s,[[10.77,3.54],[10.77,3.77]],{color:C.teal});
  path(s,[[5.92,4.61],[5.92,5.15],[9.13,5.15]],{color:C.teal});
  band(s,'SQL Server lưu dữ liệu nghiệp vụ và audit. Tệp bằng chứng dùng volume riêng');
}

// 06 — Sequence
{
  const s = slide(arch, 'Một yêu cầu phê duyệt đi qua hệ thống', 'Quyết định duyệt cập nhật hồ sơ, khóa Scope và ghi lại người thực hiện', {
    visual: 'Sequence diagram với bốn lifeline và nhánh khi trạng thái đã đổi',
    objective: 'Minh họa đường đi của một yêu cầu quản lý',
    notes: ['Khi Approver chọn duyệt, trình duyệt gửi yêu cầu POST có mã CSRF. Router và middleware xử lý lớp kiểm tra chung. Controller tiếp tục kiểm tra vai trò Approver, tìm Engagement và xác nhận trạng thái vẫn là PENDING_APPROVAL. Nếu điều kiện đúng, ứng dụng đổi trạng thái, khóa Scope, lưu quyết định rồi ghi audit log. Sau đó trình duyệt được điều hướng về danh sách phê duyệt. Nếu trạng thái đã đổi, hệ thống trả thông báo. Mã hiện tại thực hiện chuỗi ghi của thao tác duyệt qua các lời gọi riêng.'],
    sources: ['app/core/Router.php::dispatch', 'app/middleware/AuthMiddleware.php::handle', ac + '::approve', 'app/models/ScopeModel.php::setLockedForEngagement', 'app/helpers/AuditHelper.php::log'],
  });
  const xs=[1.68,4.87,8.06,11.25];
  ['Approver','Router và kiểm tra','Nghiệp vụ duyệt','SQL Server'].forEach((a,i)=>{
    node(s,xs[i]-1.06,2.16,2.12,.6,a,'',{size:15});
    line(s,xs[i],2.77,xs[i],6.02,{color:'94A3B8',dash:'dash'});
  });
  function message(i,j,y,label, dashed=false) {
    path(s,[[xs[i],y],[xs[j],y]],{color:C.deepBlue,dash:dashed?'dash':undefined});
    const left=Math.min(xs[i],xs[j]);
    const width=Math.abs(xs[j]-xs[i]);
    txt(s,label,left+.05,y-.32,width-.10,.28,{size:14,align:'center',color:C.deepBlue});
  }
  message(0,1,3.32,'Yêu cầu duyệt (POST)');
  message(1,2,3.91,'Session và CSRF hợp lệ');
  message(2,3,4.5,'Đọc trạng thái Engagement');
  message(2,3,5.09,'Ghi quyết định, Scope, audit');
  path(s,[[xs[2],5.68],[xs[0],5.68]],{color:C.deepBlue,dash:'dash'});
  txt(s,'Về hàng chờ duyệt',xs[0]+.10,5.36,xs[1]-xs[0]-.20,.28,{size:14,align:'center',color:C.deepBlue});
  band(s,'Điều kiện ghi: vai trò Approver và Engagement đang PENDING_APPROVAL');
}

// 07 — Actors
{
  const s = slide(actors, 'Sáu vai trò sử dụng hệ thống', 'Các vai trò đại diện cho nhiệm vụ khác nhau trong cùng một ứng dụng', {
    visual: 'Sơ đồ tác nhân 3–3 kết nối với một hệ thống',
    objective: 'Xác định đủ sáu vai trò trong mã nguồn',
    notes: ['Cơ sở dữ liệu định nghĩa sáu mã vai trò. PM điều phối hồ sơ. Approver quyết định phê duyệt và xử lý bước chốt Finding sau retest. Pentester ghi nhận và kiểm tra lại. Asset Owner chịu trách nhiệm xử lý Finding được giao. Stakeholder đọc báo cáo tổng hợp và theo dõi qua dashboard. Admin quản lý tài khoản và nhật ký. Các nhóm trên hình diễn tả cách sử dụng ứng dụng. Quyền ở mức hồ sơ thay đổi theo từng chức năng, vì vậy sơ đồ tác nhân cần được đọc cùng ma trận ở phần sau.'],
    sources: ['database/seed.sql (vai trò)', 'app/controllers/DashboardController.php::index', 'app/views/partials/sidebar.php', ec, rc, rep],
  });
  node(s,4.78,3.29,3.77,1.32,'Hệ thống quản lý\nkiểm thử nội bộ','',info);
  const left=[['Project Manager','Điều phối Engagement'],['Approver','Quyết định phê duyệt'],['Pentester','Ghi nhận và retest']];
  const right=[['Asset Owner','Khắc phục Finding'],['Stakeholder','Theo dõi kết quả'],['Admin','Quản trị và audit']];
  left.forEach(([a,b],i)=>{
    const y=2.25+i*1.28;
    node(s,.6,y,3.51,.95,a,b);
    path(s,[[4.11,y+.475],[4.43,y+.475],[4.43,3.57+i*.38],[4.78,3.57+i*.38]],{color:C.deepBlue});
  });
  right.forEach(([a,b],i)=>{
    const y=2.25+i*1.28;
    node(s,9.22,y,3.51,.95,a,b);
    path(s,[[9.22,y+.475],[8.89,y+.475],[8.89,3.57+i*.38],[8.55,3.57+i*.38]],{color:C.deepTeal});
  });
}

// 08 — Responsibilities
{
  const s = slide(actors, 'Trách nhiệm và quyền quyết định theo vai trò', '', {
    visual: 'Bảng đối chiếu vai trò, trách nhiệm và quyết định',
    objective: 'Giải thích sự phân công trách nhiệm qua từng mốc',
    notes: ['Quyết định phê duyệt Engagement và quyết định xác nhận Finding thuộc hai vai trò khác nhau. PM lập kế hoạch, điều phối và xác nhận Finding của hồ sơ mình tạo. Approver quyết định cho phép tiến hành và chốt Finding đủ điều kiện sau retest. Pentester có trách nhiệm lập hồ sơ kết quả và ghi nhận PASS hoặc FAIL cho Finding phù hợp. Asset Owner báo đã khắc phục theo phân công. Phần báo cáo giúp Stakeholder theo dõi kết quả, còn Admin quản trị tài khoản và xem dấu vết thao tác.'],
    sources: [ec, ac, asc, fc + '::allowedStatusActions', rc + '::loadContext', rep, 'app/controllers/UserController.php', 'app/controllers/AuditController.php'],
  });
  rowTable(s,['Vai trò','Trách nhiệm chính','Quyết định hoặc thao tác chính'],[
    ['Project Manager','Điều phối hồ sơ và nhân sự','Gửi duyệt, giao việc, xác nhận hoặc đóng'],
    ['Approver','Kiểm soát phê duyệt','Duyệt / từ chối đợt, chốt hoặc trả Finding'],
    ['Pentester','Ghi nhận và kiểm tra lại','Nộp Finding, ghi PASS / FAIL'],
    ['Asset Owner','Khắc phục Finding được giao','Báo đã khắc phục'],
    ['Stakeholder','Theo dõi kết quả','Xem báo cáo tổng hợp'],
    ['Admin','Quản trị tài khoản và audit','Đổi trạng thái tài khoản, xem audit log'],
  ],[2.60,4.12,5.41],{y:1.96,rowH:.64,size:16});
}

// 09 — Role / permission
{
  const s = slide(actors, 'Ma trận quyền thao tác trên hồ sơ', 'Có = theo vai trò     ĐK = kèm điều kiện nghiệp vụ     — = vai trò không được cấp quyền', {
    visual: 'Bảng PowerPoint gốc dùng ba ký hiệu quyền',
    objective: 'Phân biệt quyền vai trò và điều kiện hồ sơ',
    notes: ['Đọc hàng xem Engagement trước. Controller hiện cho năm vai trò nghiệp vụ xem danh sách và chi tiết ở cấp vai trò. Các truy vấn Finding và chi tiết báo cáo dùng điều kiện chặt hơn theo đối tượng. PM có thể sửa hoặc gửi duyệt theo trạng thái, còn xác nhận Finding và đóng Engagement đòi hỏi PM là người tạo Engagement. Pentester cần được phân công và có điều kiện tác giả theo thao tác. Asset Owner chỉ báo đã sửa khi được giao. Approver quyết định sau PASS. Quyền hiện màn hình và điều kiện của thao tác ghi được mô tả chi tiết trong tài liệu phân tích.'],
    sources: [ec + '::VIEW_ROLES, submitForApproval, close', ac, asc, 'app/controllers/ScopeController.php::assertEditable', fc + '::allowedStatusActions', fm + '::visibleFindings', rc + '::loadContext', rep + '::view', 'app/controllers/AuditController.php'],
  });
  rowTable(s,['Thao tác','Admin','PM','Approver','Pentester','Asset Owner','Stakeholder'],[
    ['Quản lý tài khoản / xem audit','Có','—','—','—','—','—'],
    ['Xem danh sách và chi tiết Engagement','—','Có','Có','Có','Có','Có'],
    ['Tạo Engagement','—','Có','—','—','—','—'],
    ['Sửa Scope / gửi duyệt / phân công','—','ĐK','—','—','—','—'],
    ['Duyệt hoặc từ chối Engagement','—','—','ĐK','—','—','—'],
    ['Xem danh sách và chi tiết Finding','—','ĐK','ĐK','ĐK','ĐK','—'],
    ['Lập, nộp Finding / ghi kết quả retest','—','—','—','ĐK','—','—'],
    ['Xác nhận Finding / giao khắc phục','—','ĐK','—','—','—','—'],
    ['Báo đã sửa / chốt Finding sau PASS','—','—','ĐK','—','ĐK','—'],
    ['Đóng Engagement','—','ĐK','—','—','—','—'],
    ['Xem báo cáo tổng hợp / chi tiết¹','—','Có / ĐK','—','—','—','Có / —'],
  ],[4.03,1.04,1.02,1.30,1.43,1.56,1.75],{y:2.08,rowH:.34,size:13.5,verticalMargin:2});
  band(s,'¹ PM tạo Engagement được xem chi tiết. Stakeholder xem số liệu tổng hợp',{size:14,y:6.43});
}

// 10 — Collaboration
{
  const s = slide(actors, 'Hồ sơ chuyển tay qua các mốc quyết định', 'Người nhận tiếp tục xử lý từ dữ liệu và trạng thái mà bước trước đã lưu', {
    visual: 'Hai dải bàn giao chạy từ trái sang phải',
    objective: 'Giải thích nội dung bàn giao và trách nhiệm người nhận',
    notes: ['Bắt đầu từ dòng trên. PM gửi một gói gồm kế hoạch và Scope cho Approver. Khi có quyết định duyệt, PM nhận lại hồ sơ cùng phạm vi đã khóa để phân công Pentester. Dòng dưới bắt đầu bằng Finding đã nộp. PM xác nhận và chuyển việc cho Asset Owner. Khi Asset Owner báo đã sửa, Pentester đã báo cáo và còn được phân công cập nhật kết quả kiểm tra lại. Nếu PASS, hồ sơ có thể chuyển sang quyết định của Approver. Stakeholder tiếp cận kết quả ở màn hình báo cáo. Admin theo dõi nhật ký riêng.'],
    sources: [ec + '::submitForApproval', ac, asc, fc + '::allowedStatusActions', rc + '::loadContext', rep],
  });
  const chains=[
    ['BÀN GIAO KẾ HOẠCH',2.65,[['PM','Gửi kế hoạch và Scope'],['Approver','Quyết định duyệt'],['PM','Giao Engagement'],['Pentester','Nhận việc đã duyệt']]],
    ['BÀN GIAO KẾT QUẢ',4.64,[['Pentester','Nộp Finding'],['PM','Xác nhận và giao sửa'],['Asset Owner','Báo đã sửa'],['Pentester','Ghi PASS / FAIL'],['Approver','Quyết định sau PASS']]],
  ];
  for (const [label,y,steps] of chains) {
    tag(s,label,.6,y-.37,11);
    const gap=.28;
    const width=(W-2*M-(steps.length-1)*gap)/steps.length;
    steps.forEach(([a,b],i)=>{
      const x=.6+i*(width+gap);
      node(s,x,y,width,1.18,a,b,i===steps.length-1?info:{});
      if(i<steps.length-1) path(s,[[x+width,y+.59],[x+width+gap,y+.59]],{color:C.deepBlue});
    });
  }
  band(s,'Stakeholder đọc kết quả tổng hợp. Admin theo dõi dấu vết qua audit log');
}

// 11 — Lifecycle overview
{
  const s = slide(flow, 'Vòng đời đợt kiểm thử nội bộ', 'Engagement có thể đóng khi mọi Finding đã đóng hoặc được xác định là báo nhầm', {
    dark: true, visual: 'Luồng năm mốc với hai điều kiện quay lại',
    objective: 'Giải thích điểm bắt đầu, kết thúc và các vòng lặp chính',
    notes: ['Bắt đầu bằng bản nháp cùng ít nhất một mục Scope không bị loại trừ. Phê duyệt khóa phạm vi. Sau phân công thành công đầu tiên trên hồ sơ đã duyệt, Engagement chuyển sang IN_PROGRESS. Finding đã xác nhận có thể đi qua khắc phục, kiểm tra lại và quyết định đóng của Approver. Nếu kiểm tra lại FAIL hoặc Approver trả hồ sơ sau PASS, Asset Owner có thể xử lý tiếp. Đóng Engagement là một quyết định riêng của PM tạo hồ sơ. Câu truy vấn cũng cho phép đóng ở APPROVED nếu đáp ứng điều kiện Finding, kể cả khi chưa có Finding nào.'],
    sources: [ec + '::submitForApproval, close', ac, asc + '::store', fc + '::allowedStatusActions', rc + '::store', rep],
  });
  const stages=[['Lập hồ sơ','PM tạo Engagement\nvà khai báo Scope'],['Duyệt','Approver duyệt\nvà Scope được khóa'],['Triển khai','PM phân công,\nPentester ghi nhận'],['Xử lý Finding','Xác nhận, sửa,\nretest và quyết định'],['Đóng đợt','PM tạo hồ sơ\nxác nhận đóng']];
  stages.forEach(([a,b],i)=>{
    const x=.6+i*2.47;
    node(s,x,3.0,2.24,1.66,a,b,{stroke:i===4?C.teal:'35556C'});
    if(i<4) path(s,[[x+2.24,3.83],[x+2.47,3.83]],{color:C.blue});
  });
  tag(s,'Từ chối → PM cập nhật và gửi lại',.6,2.38,6,{color:C.amber,size:15});
  path(s,[[4.19,3.0],[4.19,2.75],[1.72,2.75],[1.72,3.0]],{color:C.amber});
  tag(s,'FAIL hoặc trả lại → Asset Owner xử lý tiếp',6.13,5.42,6.6,{color:C.amber,size:15,align:'right'});
  path(s,[[9.57,4.66],[9.57,5.19],[8.72,5.19],[8.72,4.66]],{color:C.amber});
  band(s,'Đầu ra: trạng thái Engagement và tổng hợp Finding trên màn hình báo cáo');
}

// 12 — Swimlane
{
  const s = slide(flow, 'Luồng duyệt Scope và giao Engagement', 'Từ chối cần lý do. Duyệt xong, hệ thống khóa phạm vi trước khi phân công', {
    visual: 'Swimlane bốn làn, một quyết định duyệt và đường gửi lại',
    objective: 'Chỉ rõ ai làm việc gì và ai nhận bàn giao',
    notes: ['Đi theo các mũi tên từ làn PM. PM tạo hoặc cập nhật hồ sơ và thêm Scope. Khi gửi, ứng dụng yêu cầu ít nhất một mục không bị loại trừ rồi đặt trạng thái chờ duyệt. Approver chọn một trong hai nhánh. Nếu từ chối, hồ sơ quay lại PM với lý do và Scope có thể sửa. Nếu duyệt, hệ thống ghi quyết định và khóa Scope. PM phân công sau khi hồ sơ đã được duyệt. Sơ đồ dừng ở thời điểm Pentester nhận việc, sau đó việc xử lý Finding được minh họa qua tình huống ở slide 14.'],
    sources: [ec + '::submitForApproval', 'app/models/EngagementModel.php::countActiveScope', ac + '::approve, reject', asc + '::store', 'app/controllers/ScopeController.php::assertEditable'],
  });
  const laneY=[2.24,3.21,4.18,5.15];
  ['PM','Hệ thống','Approver','Pentester'].forEach((name,i)=>{
    rect(s,.6,laneY[i],12.13,.94,i%2?'EDF3F8':'FFFFFF',C.line);
    rect(s,.6,laneY[i],1.5,.94,C.surface);
    txt(s,name,.71,laneY[i],1.26,.94,{size:15,bold:true,color:C.white});
  });
  const py=2.38, sy=3.36, ay=4.25, ty=5.31;
  node(s,2.41,py,2.14,.65,'Lập hồ sơ và Scope','',{size:14});
  node(s,4.90,sy,2.17,.64,'PENDING_APPROVAL','',{...info,size:13.5});
  rect(s,5.35,ay,1.28,.8,C.paleAmber,'FDE68A',{type:S.diamond});
  txt(s,'Duyệt?',5.52,ay+.20,.94,.37,{size:13.5,bold:true,align:'center',color:C.deepAmber});
  node(s,7.52,sy,2.20,.64,'Khóa Scope','',{...ok,size:15});
  node(s,9.98,py,2.32,.65,'Phân công','',{size:15});
  node(s,9.98,ty,2.32,.65,'Nhận việc','',{...info,size:15});
  path(s,[[4.55,2.705],[5.99,2.705],[5.99,sy]],{color:C.deepBlue});
  tag(s,'Gửi',4.94,2.41,.85,{size:12});
  path(s,[[5.99,4],[5.99,ay]],{color:C.deepBlue});
  path(s,[[6.63,4.65],[8.62,4.65],[8.62,4]],{color:C.deepTeal});
  txt(s,'Duyệt',7.13,4.31,1.23,.3,{size:13,color:C.deepTeal});
  path(s,[[9.72,3.68],[11.14,3.68],[11.14,3.03]],{color:C.deepTeal});
  path(s,[[12.30,2.705],[12.51,2.705],[12.51,5.635],[12.30,5.635]],{color:C.deepBlue});
  path(s,[[5.35,4.65],[3.48,4.65],[3.48,3.03]],{color:C.deepRed});
  txt(s,'Từ chối',3.69,4.31,1.52,.3,{size:13,color:C.deepRed});
  band(s,'Gửi duyệt cần ít nhất một mục Scope được đưa vào kiểm thử');
}

// 13 — Engagement states
{
  const s = slide(flow, 'Sáu trạng thái của Engagement', 'Mỗi chuyển trạng thái gắn với một vai trò và một điều kiện nghiệp vụ', {
    visual: 'Sơ đồ trạng thái với nhánh gửi lại và hai điểm có thể đóng',
    objective: 'Trình bày đầy đủ các chuyển trạng thái đã triển khai',
    notes: ['DRAFT là trạng thái khi PM tạo hồ sơ. Từ DRAFT hoặc REJECTED, PM có thể gửi duyệt nếu hồ sơ có Scope tham gia kiểm thử. Approver chỉ quyết định trên hồ sơ đang chờ. Phân công thành công chuyển hồ sơ đã duyệt sang IN_PROGRESS. Hai đường sang CLOSED thể hiện rằng PM tạo hồ sơ có thể đóng từ APPROVED hoặc IN_PROGRESS. Điều kiện chung là không còn Finding ở ngoài hai trạng thái kết thúc. REJECTED vẫn là trạng thái có thể chỉnh sửa và gửi lại. Báo cáo là một màn hình riêng, nên việc xem báo cáo không thay đổi vòng đời.'],
    sources: [schema + ' (CK_engagements_status)', ec + '::store, submitForApproval, close', ac + '::approve, reject', asc + '::store', rep],
  });
  const n = (x,y,w,name,style={})=>node(s,x,y,w,.72,name,'',{size:15,...style});
  n(.6,3.41,1.78,'DRAFT');
  n(3.2,3.41,2.48,'PENDING_APPROVAL',info);
  n(6.63,3.41,2.04,'APPROVED',ok);
  n(9.71,3.41,3.02,'IN_PROGRESS',info);
  n(3.2,5.12,2.48,'REJECTED',no);
  n(9.71,5.12,3.02,'CLOSED',ok);
  path(s,[[2.38,3.77],[3.2,3.77]],{color:C.deepBlue});
  path(s,[[5.68,3.77],[6.63,3.77]],{color:C.deepTeal});
  path(s,[[8.67,3.77],[9.71,3.77]],{color:C.deepBlue});
  txt(s,'PM gửi duyệt',.99,2.96,2.25,.31,{size:15,align:'right',color:C.deepBlue});
  txt(s,'Approver duyệt',4.98,2.96,2.54,.31,{size:15,align:'center',color:C.deepTeal});
  txt(s,'PM phân công thành công',7.91,2.96,3.52,.31,{size:15,align:'center',color:C.deepBlue});
  path(s,[[4.04,4.13],[4.04,5.12]],{color:C.deepRed});
  path(s,[[4.86,5.12],[4.86,4.13]],{color:C.deepBlue});
  txt(s,'Approver từ chối',1.75,4.49,2.14,.29,{size:14,align:'right',color:C.deepRed});
  txt(s,'PM gửi lại',4.99,4.49,1.60,.29,{size:14,color:C.deepBlue});
  path(s,[[7.65,4.13],[7.65,5.48],[9.71,5.48]],{color:C.deepTeal});
  path(s,[[11.22,4.13],[11.22,5.12]],{color:C.deepTeal});
  txt(s,'PM đóng¹',7.84,5.03,1.76,.36,{size:14,color:C.deepTeal,align:'center'});
  txt(s,'PM đóng¹',11.36,4.42,1.28,.52,{size:14,color:C.deepTeal});
  band(s,'¹ PM tạo hồ sơ được đóng khi mọi Finding thuộc CLOSED hoặc FALSE_POSITIVE',{size:15});
}

// 14 — Representative Finding scenario
{
  const s = slide(flow, 'Tình huống xử lý một Finding đã xác nhận', 'Minh họa bằng hồ sơ mẫu sau khi Pentester nhận phân công', {
    visual: 'Sơ đồ trạng thái Finding với nhánh retest và xử lý lại',
    objective: 'Kết nối actor, dữ liệu và các điều kiện chuyển trạng thái',
    notes: ['Giả sử Pentester phát hiện một vấn đề trong phạm vi đã duyệt. Người báo cáo lưu nháp và nộp cho PM đã tạo Engagement. PM có thể đánh dấu báo nhầm. Trong nhánh xác nhận, PM giao sửa cho Asset Owner đang hoạt động thuộc đúng phòng ban. Khi báo đã sửa, Finding chuyển READY_FOR_RETEST. PASS được lưu ở bản ghi Remediation và Finding giữ nguyên trạng thái đó để chờ Approver. FAIL hoặc quyết định trả lại chuyển Finding sang REOPENED. Nếu Approver đóng Finding và toàn bộ Finding khác đã kết thúc, PM có thể thực hiện bước đóng Engagement.'],
    sources: [fc + '::editableEngagement, allowedStatusActions', rc + '::store, loadContext, availableOwners', ec + '::close', schema + ' (CK_findings_status, CK_remediation_retest)'],
  });
  const nodes = [
    [.6,2.49,2.52,'DRAFT','Pentester lập'],
    [3.63,2.49,2.52,'SUBMITTED','Pentester nộp'],
    [6.66,2.49,2.52,'CONFIRMED','PM xác nhận'],
    [9.69,2.49,3.04,'REMEDIATION','PM giao khắc phục'],
    [.6,4.72,2.52,'FALSE_POSITIVE','PM xác định báo nhầm'],
    [3.63,4.72,2.52,'CLOSED','Approver đóng'],
    [6.66,4.72,2.52,'READY_FOR_RETEST','Asset Owner báo đã sửa'],
    [9.69,4.72,3.04,'REOPENED','FAIL hoặc Approver trả'],
  ];
  nodes.forEach(([x,y,w,a,b],i)=>node(s,x,y,w,.93,a,b,{size:14,subSize:13,...([4,7].includes(i)?no:[5].includes(i)?ok:i===6?info:{})}));
  for(const x of [3.12,6.15,9.18]) path(s,[[x,2.955],[x+.51,2.955]],{color:C.deepBlue});
  path(s,[[4.33,3.42],[4.33,4.07],[1.86,4.07],[1.86,4.72]],{color:C.deepRed});
  path(s,[[11.21,3.42],[11.21,3.83],[7.92,3.83],[7.92,4.72]],{color:C.deepBlue});
  path(s,[[6.66,5.185],[6.15,5.185]],{color:C.deepTeal});
  path(s,[[9.18,5.185],[9.69,5.185]],{color:C.deepRed});
  path(s,[[11.21,5.65],[11.21,5.99],[7.92,5.99],[7.92,5.65]],{color:C.deepTeal});
  txt(s,'Báo đã sửa lại',8.56,5.99,2.34,.29,{size:13,color:C.deepTeal,align:'center'});
  txt(s,'PASS → Approver quyết định',3.71,4.32,4.46,.28,{size:14,color:C.deepTeal});
  band(s,'PASS lưu trên Remediation. Finding giữ READY_FOR_RETEST để chờ quyết định',{size:14});
}

// 15 — Synthesis
{
  const s = slide(flow, 'Kiến trúc, tác nhân và vòng đời hồ sơ', 'Engagement liên kết kế hoạch, quyền quyết định và kết quả kiểm thử', {
    dark: true, visual: 'Ba tầng liên kết trên một hồ sơ Engagement',
    objective: 'Tóm lược cách ba góc nhìn cùng giải thích hệ thống',
    notes: ['Nhìn lại một lần theo ba góc. Về kiến trúc, ứng dụng PHP gom hồ sơ quan hệ trong SQL Server và quản lý tệp bằng chứng qua luồng riêng. Về tác nhân, mỗi quyết định có trách nhiệm rõ và quyền cụ thể còn phụ thuộc trạng thái hoặc quan hệ với hồ sơ. Về quy trình, trạng thái và dữ liệu bàn giao cho biết việc gì đã hoàn tất và bước nào được phép tiếp tục. Có thể dùng sơ đồ trạng thái để giải thích vì sao một hành động hợp lệ ở thời điểm này nhưng bị chặn ở thời điểm khác.'],
    sources: [schema, 'app/core/Router.php::dispatch', ec + '::close', fc + '::allowedStatusActions', rc + '::loadContext', rep],
  });
  const rows=[
    ['KIẾN TRÚC','Ứng dụng PHP', 'SQL Server và kho tệp bằng chứng',C.blue],
    ['TÁC NHÂN','Sáu vai trò', 'Quyền theo vai trò và điều kiện hồ sơ',C.teal],
    ['VÒNG ĐỜI','Engagement và Finding', 'Trạng thái, bàn giao và quyết định',C.blue],
  ];
  rows.forEach(([label,a,b,accent],i)=>{
    const y=2.33+i*1.19;
    rect(s,.6,y,12.13,.98,C.panel,'35556C');
    rect(s,.6,y,.055,.98,accent);
    tag(s,label,.86,y+.30,2.05,{color:accent});
    txt(s,a,3.0,y+.10,4.21,.77,{size:22,bold:true});
    txt(s,b,7.29,y+.10,5.10,.77,{size:17,color:C.muted});
    if(i<2) path(s,[[6.67,y+.98],[6.67,y+1.19]],{color:C.teal});
  });
  band(s,'Quyết định phê duyệt, kết quả xử lý và trạng thái đóng đều có thể truy về hồ sơ');
}
