# Kết quả kiểm tra trình chiếu

## Kiểm tra trực quan

Đã xuất PDF bằng LibreOffice Impress và render 15 trang thành PNG bằng Poppler ở 115 dpi. Đã xem từng slide và contact sheet, sửa rồi xuất lại. Đợt xem cuối kiểm tra lại các trang có thay đổi.

| Phát hiện qua các lượt kiểm tra | Thay đổi đã áp dụng |
| --- | --- |
| Nhánh Admin trong sơ đồ ngữ cảnh trỏ vào khu vực kết quả | Thêm đích quản trị tài khoản và nhật ký |
| Đường từ kết quả kiểm thử trên slide 4 chạm nhầm hộp Phê duyệt | Đặt ba điểm nối nhập, Evidence và Báo cáo trên đúng hộp Finding |
| Nhãn phản hồi slide 6 cắt ngang lifeline | Dời nhãn vào khoảng trống giữa hai lifeline |
| Bảng quyền slide 9 sát chú thích sau khi bổ sung quyền xem Finding | Điều chỉnh chiều cao hàng và khoảng đệm, giữ chữ 13,5 pt |
| Nhãn đường đóng trên slide 13 dễ đọc nhầm | Rút gọn nhãn và nêu rõ điều kiện người tạo trong chú thích |

Quan sát sau sửa không thấy cắt chữ, chồng chữ ngoài chủ ý, sai dấu tiếng Việt hay mũi tên sai hướng. Bảng quyền giữ khoảng trống tách chú thích. Ảnh PNG và contact sheet nằm trong `previews/`.

## Kiểm tra gói PowerPoint và nội dung

- Tệp PPTX có 15 slide 16:9, kích thước 13,3333 × 7,5 inch, 458 đối tượng chữ và hình có thể chỉnh sửa trên slide, 66 đầu mũi tên và 2 bảng PowerPoint gốc. Không có slide dạng ảnh phẳng.
- Kiểm tra cấu trúc gói cuối trả **pass**, 0 phát hiện. Bộ dựng loại các khai báo content type thừa cho slide master mà PptxGenJS không xuất ra.
- Kiểm tra hình học với 15 slide, đúng tỷ lệ, đúng vị trí hai bảng gốc, hình học ghi chú và dấu câu tiêu đề trả **0 lỗi, 0 cảnh báo**.
- Tất cả đoạn chữ từ 3 ký tự trở lên trong nội dung slide đều tìm được trong PDF sau chuẩn hóa Unicode và khoảng trắng. Kiểm tra đối tượng ngoài canvas đạt.
- Đọc lại cả 15 phần speaker notes trong PPTX. Các phần ghi chú tiếng Việt và nguồn dùng đoạn PowerPoint có định dạng. Tổng 1.523 từ, khoảng 88–113 từ mỗi slide. Thời lượng dự kiến khoảng 10–15 phút tùy tốc độ trình bày và thời gian chỉ sơ đồ.
- Đối chiếu lại sau sửa với controller, model và schema, tập trung vào hành vi đóng Engagement, điều kiện quyền theo người dùng và việc PASS giữ Finding ở READY_FOR_RETEST.

## Giới hạn

Đã kiểm tra trình chiếu qua LibreOffice và PDF. Microsoft PowerPoint và máy chiếu thực tế chưa được dùng để kiểm tra. Quy trình ứng dụng được xác minh tĩnh từ mã. Docker daemon không cấp quyền truy cập cho phiên kiểm tra và PHP CLI không có trên PATH, nên chưa xác nhận chạy nghiệp vụ tích hợp. Slide tình huống dùng sơ đồ PowerPoint với dữ liệu giả định. Phạm vi chênh lệch giữa README và mã nằm trong PROJECT_ANALYSIS.md.

## Tự đánh giá theo rubric

| Tiêu chí | Điểm | Cơ sở |
| --- | ---: | --- |
| Chính xác và truy xuất nguồn | 28/30 | Liên kết tới mã theo slide, ghi rõ xung đột README. Kiểm chứng ứng dụng ở mức tĩnh |
| Rõ ràng | 19/20 | Bám sát ba chủ đề. Một số điều kiện quyền chi tiết nằm ở ghi chú và phân tích |
| Thiết kế trực quan | 19/20 | Nhất quán ở 15 slide. Ma trận cần mật độ cao hơn các slide khác |
| Sơ đồ | 19/20 | Có sơ đồ ngữ cảnh, tuần tự, swimlane và trạng thái. Các điều kiện phụ nằm trong ghi chú |
| Chỉnh sửa và kiểm tra kỹ thuật | 9/10 | Bảng, chữ, mũi tên và hình là thành phần gốc. Chưa có lượt mở bằng PowerPoint |
| **Tổng** | **94/100** | Tự đánh giá bản đã render |
