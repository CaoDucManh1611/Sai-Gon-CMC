# Hướng dẫn chạy bản demo trên máy khác

## Yêu cầu

- Máy Windows có Docker Desktop đã cài và được bật.
- Có kết nối Internet trong lần đầu chạy để tải Docker image, thư viện PHP/giao diện và mô hình AI cục bộ BGE-M3 (khoảng 1,2 GB).
- Giải nén nguyên thư mục repo rồi bấm đúp `CHAY-HE-THONG.bat` ở thư mục gốc. Trình duyệt sẽ mở trang web khi khởi động xong.

## Thời gian setup tham khảo

Thời gian phụ thuộc tốc độ Internet, cấu hình máy và tài nguyên Docker đã có sẵn.

- **Lần chạy đầu trên máy mới:** dự kiến khoảng **10–30 phút**. Script tự cài thư viện PHP và giao diện, build tài nguyên web, tải Docker image và khởi tạo database. Nếu Ollama chưa có mô hình BGE-M3, cần tải thêm khoảng **1,2 GB**; mạng chậm có thể làm thời gian lâu hơn.
- **Lần chạy sau:** thường khoảng **1–3 phút** khi Docker image, thư viện và mô hình đã được tải sẵn.
- Trên máy kiểm thử, giải nén ZIP sạch và cài lại thư viện/giao diện mất khoảng **6–10 phút** khi Docker image và BGE-M3 đã có sẵn. Đây là mốc tham khảo, không phải thời gian cố định cho mọi máy.

Chờ tới khi cửa sổ hiện `Đã khởi động bản demo` và trình duyệt mở trang web. Bộ demo kèm sẵn ba tài liệu tri thức: hướng dẫn khách hàng, nghiệp vụ và sản phẩm. BAT tự lưu chúng vào MongoDB; khi Ollama/Qdrant sẵn sàng, BAT chờ lập chỉ mục xong trước khi mở web. Nếu có cảnh báo RAG chưa sẵn sàng thì tài liệu vẫn được lưu, nhưng chatbot RAG chưa tra cứu được cho tới khi dịch vụ AI hoạt động và lập chỉ mục hoàn tất.

Các lần chạy sau dùng lại database và mô hình trong Docker volume trên máy đó; tài khoản demo và dữ liệu mẫu không cần tạo lại. Chạy `CHAY-HE-THONG.bat stop` trong terminal để dừng ứng dụng; dữ liệu vẫn được giữ.

## Tài khoản demo

Tất cả tài khoản dưới đây dùng mật khẩu `CmcDemo!2026`.

| Vai trò | Tên đăng nhập |
| --- | --- |
| Khách hàng | `demo_customer` |
| Kinh doanh | `demo_sales` |
| Quản lý | `demo_manager` |
| Kho | `demo_warehouse` |
| Kế toán | `demo_accounting` |
| Giao nhận | `demo_delivery` |
| Quản trị viên | `demo_admin` |

Database MongoDB, Ollama và Qdrant của bản demo được tách riêng khỏi các dự án Docker khác. Tồn kho được nạp bằng phiếu đầu kỳ minh họa; giá và định mức cần xác nhận nếu dùng cho giao dịch thật.

Groq API key không nằm trong repo hay bộ demo. Các chức năng không cần Groq vẫn dùng được; muốn bật AI Groq thì cấu hình key riêng trên máy trình diễn.

## Đưa lên Git

Seeder, file Compose và script khởi chạy được commit như mã nguồn nên người nhận kéo repo về sẽ có sẵn hướng dẫn để tự tạo database demo. Database MongoDB, `.env`, APP_KEY, API key, mô hình AI và volume Docker là dữ liệu máy cục bộ, không được đưa lên Git.

## Chia sẻ cho máy khác

Gửi toàn bộ file ZIP, yêu cầu người nhận giải nén hết thư mục rồi mở CHAY-HE-THONG.bat. File BAT không chứa toàn bộ mã nguồn. Máy nhận cần Docker Desktop đang dùng Linux containers và Internet lần đầu. Dữ liệu demo được tạo riêng trên máy nhận; đơn hàng, file tải lên và khóa API trên máy gửi không nằm trong gói. Không xóa volume Docker nếu muốn giữ dữ liệu.
