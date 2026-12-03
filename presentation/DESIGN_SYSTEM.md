# Thiết kế trình chiếu

Canvas PowerPoint 16:9, 13⅓ × 7½ inch. Lề ngang 0,60 inch. Điểm neo tiêu đề và chú thích dùng chung từ bộ dựng. Slide Master light/dark giữ nền, đường chân trang và số slide.

| Thành phần | Quy ước |
| --- | --- |
| Nền tối | Navy #0B1220, panel #111C2E và node #172D45 cho bìa, tổng quan và các mốc chính |
| Nền sáng | #F8FAFC với chữ #0F172A và chú thích #475569 |
| Luồng thông thường | Xanh lam #38BDF8 trên nền tối, #075985 trên nền sáng |
| Kiểm soát hoàn thành | Xanh ngọc #2DD4BF và nền nhạt tương ứng |
| Quyết định / quay lại | Hổ phách #F59E0B và nhãn tương phản đậm |
| Từ chối / mở lại | Đỏ #EF4444 và nền đỏ nhạt |
| Chữ | Segoe UI. Bìa 43 pt, tiêu đề 32 pt, chú thích 17 pt, nhãn sơ đồ 13–17 pt, ma trận 13,5 pt |

Khối chữ nhật là thành phần, hoạt động hoặc trạng thái theo tiêu đề slide. Hình thoi biểu thị quyết định ở swimlane. Mũi tên chỉ hướng chuyển xử lý. Hộp viền nét đứt thể hiện ranh giới. Ma trận dùng màu và chữ **Có**, **ĐK** hoặc **—** để đọc được khi trình chiếu đơn sắc. Các đường nối, nhãn và khối sơ đồ là đối tượng PowerPoint có thể chỉnh sửa. Hai bảng vai trò là bảng PowerPoint gốc.

Bộ dựng sử dụng Node.js cùng PptxGenJS và JSZip. Từ gốc dự án, chạy `node presentation/src/build.cjs` trong môi trường có thể resolve `pptxgenjs` và `jszip`. Có thể truyền đường dẫn tệp PPTX dự thảo qua đối số đầu tiên. Sau khi xuất PDF và ảnh từng trang, chạy `python presentation/src/verify.py` với Pillow và Poppler có sẵn để kiểm tra gói và tạo contact sheet.
