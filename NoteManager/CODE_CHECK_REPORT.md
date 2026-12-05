# Báo cáo kiểm tra bản sửa

- Sửa `@endif@if` ở trang chủ bằng 2 khối điều kiện độc lập, tránh Blade đọc sai directive. Giữ menu xanh lá dùng chung; cập nhật Service Worker v6.
- Kiểm tra tĩnh 13 file Blade: cân bằng khối điều kiện và các directive liền nhau, đạt. Đây không phải kết quả chạy Blade compiler chính thức.
- `php -l` 69 file PHP (app/bootstrap/config/database/routes/tests/lang): không phát hiện lỗi cú pháp.
- Node kiểm tra 11 tập lệnh JavaScript/inline (thay biểu thức Blade bằng mẫu để lint): không phát hiện lỗi cú pháp. Đã bỏ khai báo fetchProfile trùng trên dashboard riêng TV3.
- Kiểm tra độc lập 5 tình huống cấu hình gửi email (hình thức hợp lệ, placeholder, sai địa chỉ gửi, log, Mailpit): đạt; không gửi thư qua mạng.
- Bổ sung Sanctum vào composer.json và composer.lock từ metadata gói v4.3.2 trong bản source cũ (hỗ trợ Laravel 13); kiểm tra hash lock khớp composer.json. Chưa chạy Composer để xác nhận cài đặt thực tế. Có migration bổ sung bảng token nếu chưa tồn tại.
- Bổ sung lệnh views:check, mail:setup, mail:check và các ca kiểm thử hồi quy ở tests/Feature/ViewAndMailRegressionTest.php để chạy trên máy đã cài đủ Laravel.
- Giới hạn: môi trường kiểm tra không có Composer, driver DB PHP và vendor Laravel 13 đầy đủ; bản vendor cũ bị thiếu nhiều tệp, không có BladeCompiler. Không thể chạy Laravel, PHPUnit, biên dịch Blade thật, kết nối SMTP hoặc kiểm tra trình duyệt end-to-end tại đây. Không thể khẳng định không còn lỗi runtime.
- Dashboard HTML riêng của TV3 còn gọi các API token/CRUD chưa được nối vào hệ thống TV2 (ví dụ /api/user-profile, /api/notes, /api/labels); cộng tác/WebSocket chưa nghiệm thu. Không tự ý bỏ xác thực hoặc làm giả email để che lỗi.
- Không đóng gói .env, mật khẩu ứng dụng, APP_KEY cá nhân hoặc vendor cũ. Giữ DB và APP_KEY của bạn khi chuyển bản; không migrate:fresh.
