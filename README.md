STILLNOTE – ỨNG DỤNG QUẢN LÝ GHI CHÚ
Đồ án cuối kỳ – Lập trình Web và Ứng dụng

======================================================================
1. THÔNG TIN TRUY CẬP
======================================================================

Website online: https://stillnote.id.vn
Link GitHub:
Link video demo:

Địa chỉ chạy trên máy cá nhân (local): http://127.0.0.1:8000

======================================================================
2. YÊU CẦU MÔI TRƯỜNG
======================================================================

- PHP 8.3 trở lên (khuyến nghị PHP 8.4).
- Composer 2.x (https://getcomposer.org/).
- Node.js 22.12 trở lên và npm (https://nodejs.org/).
- MySQL 8.0 hoặc MariaDB 10.6 trở lên.
- Có thể dùng XAMPP để chạy MySQL và phpMyAdmin.
  Lưu ý: PHP đi kèm một số bản XAMPP có thể không đủ phiên bản.
  Cần bảo đảm lệnh php trong Terminal sử dụng PHP 8.3 trở lên.
- Bật các PHP extension cần thiết: pdo_mysql, mbstring, openssl,
  fileinfo, curl, dom, xml, xmlwriter, tokenizer, ctype, session.
  Bật thêm pdo_sqlite và sqlite3 nếu chạy PHPUnit.
- Trình duyệt Chrome hoặc Edge; có thể dùng Visual Studio Code.

Kiểm tra các công cụ đã được cài đặt bằng Terminal:

    php -v
    composer -V
    node -v
    npm -v

======================================================================
3. CÀI ĐẶT DỰ ÁN LOCAL (WINDOWS)
======================================================================

Bước 1: Giải nén mã nguồn
------------------------
Giải nén ZIP mã nguồn vào một thư mục trên máy tính. Mở thư mục
chứa file artisan, composer.json và package.json bằng VS Code.
Chọn Terminal > New Terminal. Tất cả các lệnh bên dưới được chạy
ở thư mục chứa file artisan, trừ khi có hướng dẫn khác.

Sử dụng bản mã nguồn đã tích hợp bản vá chia sẻ và WebSocket.
Trong thư mục dự án phải có realtime/server.mjs, realtime/package.json
và public/member2-assets/app.js.

Nếu bản mã nguồn chưa được cập nhật, giải nén Stillnote_Hosting_Patch.zip,
mở thư mục:
    stillnote-patch/files/stillnote/NoteManager_TV2_UuTien_Da_Ghep_TV3/
Chép toàn bộ nội dung bên trong vào thư mục Laravel local, chọn thay
thế các file trùng tên. Sao lưu mã nguồn cũ trước khi thực hiện.
Bỏ qua thư mục files/public_html và không chạy apply.php trên local.
Nếu bản nộp đã ghép bản vá thì bỏ qua thao tác này.

Bước 2: Cài đặt thư viện
-----------------------
Chạy lần lượt:

    composer install
    npm install
    npm run build

Cài đặt thư viện cho WebSocket nếu thư mục realtime/node_modules
chưa có thư viện ws:

    npm install --prefix realtime

Bước 3: Tạo cơ sở dữ liệu MySQL
------------------------------
1. Mở XAMPP Control Panel, nhấn Start ở MySQL.
2. Nhấn Start ở Apache nếu cần sử dụng phpMyAdmin của XAMPP.
3. Truy cập http://localhost/phpmyadmin (đổi cổng nếu đã cấu hình khác).
4. Chọn New (Mới), tạo database tên web_note_management.
5. Chọn bảng mã utf8mb4_unicode_ci (nếu có), sau đó nhấn Create.

Có thể dùng công cụ quản lý MySQL khác để tạo database tương đương.
Không cần nhập dữ liệu SQL thủ công; Laravel sẽ tạo bảng bằng migration.

Bước 4: Tạo và cấu hình file .env
--------------------------------
Nếu chưa có file .env, sao chép .env.example thành .env.

Windows PowerShell:
    Copy-Item .env.example .env

Windows CMD:
    copy .env.example .env

Nếu đang sử dụng một database local có dữ liệu, giữ file .env và
APP_KEY hiện tại; không sao chép đè và không tạo lại APP_KEY.

Mở .env bằng VS Code, sửa các thông số sau cho đúng máy local:

    APP_NAME=Stillnote
    APP_ENV=local
    APP_DEBUG=true
    APP_URL=http://127.0.0.1:8000

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=web_note_management
    DB_USERNAME=root
    DB_PASSWORD=

    SESSION_DRIVER=database
    CACHE_STORE=database
    QUEUE_CONNECTION=database

Nếu MySQL có mật khẩu hoặc cổng khác 3306, điền giá trị tương ứng.
Không dùng thông tin đăng nhập database của hosting cho bản local.

Bước 5: Khởi tạo Laravel
-----------------------
Chỉ chạy lệnh sau nếu APP_KEY trong .env đang trống:

    php artisan key:generate

Tiếp tục chạy:

    php artisan optimize:clear
    php artisan migrate
    php artisan storage:link

Migration sẽ tạo các bảng cần thiết. Không chạy migrate:fresh vì
lệnh đó xóa các bảng và dữ liệu đang có.
Nếu storage:link báo liên kết đã tồn tại và đang trỏ đúng thư mục
storage/app/public thì không cần tạo lại. Nếu Windows không cho tạo
liên kết, mở Terminal với quyền phù hợp hoặc bật Developer Mode.

Bước 6: Cấu hình email xác minh và quên mật khẩu
------------------------------------------------
Dùng một tài khoản Gmail làm địa chỉ gửi thư:
1. Bật xác minh 2 bước tại https://myaccount.google.com/security
2. Tạo mật khẩu ứng dụng tại https://myaccount.google.com/apppasswords
3. Chạy lệnh:

    php artisan mail:setup

4. Nhập địa chỉ Gmail gửi thư và mật khẩu ứng dụng 16 ký tự khi được
   hỏi. Không nhập mật khẩu đăng nhập Gmail thông thường.
5. Chạy tiếp:

    php artisan optimize:clear
    php artisan mail:check

6. Nhập một địa chỉ email nhận thư thử. Kiểm tra hộp thư đến và thư rác.

Lệnh mail:setup tự cấu hình SMTP trong .env. Không cần mỗi người dùng
đăng ký một mật khẩu ứng dụng. Chỉ người quản trị bản local cần cấu hình.
Nếu chưa cấu hình SMTP, không thể kiểm thử gửi email thật. Website
online sử dụng cấu hình gửi thư riêng của hosting.
Không đưa file .env, mật khẩu Gmail hay khóa xác thực lên GitHub.

Bước 7: Cấu hình WebSocket local
--------------------------------
Kiểm tra APP_URL=http://127.0.0.1:8000 trong .env trước khi chạy:

    php artisan optimize:clear
    php artisan realtime:setup

Khi được hỏi địa chỉ WebSocket, nhập:

    ws://127.0.0.1:6001/ws

Lệnh sẽ tự lưu REALTIME_URL, REALTIME_SECRET và REALTIME_ORIGIN vào
.env. Không cần tự tạo hoặc công khai khóa xác thực.
Luôn truy cập bằng 127.0.0.1:8000 để khớp APP_URL và origin WebSocket.
Không sử dụng địa chỉ WebSocket local cho website HTTPS online.

======================================================================
4. CHẠY ỨNG DỤNG LOCAL
======================================================================

Bảo đảm MySQL đang chạy. Mở các Terminal riêng biệt trong VS Code,
tất cả đều ở thư mục chứa artisan.

Terminal 1 – Laravel (website chính):

    php artisan serve --host=127.0.0.1 --port=8000

Địa chỉ website: http://127.0.0.1:8000

Terminal 2 – WebSocket (cộng tác thời gian thực):

    node realtime/server.mjs

Kết quả mong đợi: Stillnote WebSocket listening on 6001
Kiểm tra máy chủ WebSocket tại http://127.0.0.1:6001/health

Terminal 3 – Queue Worker (nếu cần xử lý các tác vụ hàng đợi):

    php artisan queue:work

Giữ Terminal 1 và Terminal 2 chạy trong suốt quá trình sử dụng.
Bản vá gửi thông báo chia sẻ trực tiếp; Queue Worker chỉ cần cho
các tác vụ được đưa vào hàng đợi, nếu có.
Do đã chạy npm run build, không cần mở thêm Terminal npm run dev.

Mở Chrome hoặc Edge, truy cập http://127.0.0.1:8000 để đăng ký và đăng
nhập. Khi xác minh email local, mở liên kết trên chính máy đang chạy
Laravel và đăng nhập đúng tài khoản.

Để dừng dịch vụ, nhấn Ctrl+C trong từng Terminal đang chạy.
Ở những lần sử dụng sau, chỉ cần bật MySQL và chạy lại các Terminal
ở mục 4; không cần tạo database, APP_KEY hay cài đặt thư viện lại.

======================================================================
5. KIỂM TRA CHỨC NĂNG LOCAL
======================================================================

5.1. Kiểm tra chia sẻ và WebSocket
- Tạo hai tài khoản A và B, xác minh email.
- Đăng nhập A trên Chrome thường, B trên Chrome ẩn danh.
- A tạo ghi chú không khóa, chờ lưu xong, chọn Chia sẻ.
- Nhập email của B, chọn Có thể sửa và thêm quyền chia sẻ.
- B mở mục Được chia sẻ với tôi, sau đó mở ghi chú vừa nhận.
- Mở cùng ghi chú ở cả hai tài khoản, kiểm tra trạng thái WebSocket.
- Sửa nội dung ở A, chờ tự động lưu và kiểm tra B tự cập nhật.
- Để xác nhận WebSocket thật, mở F12 > Network > WS > Messages,
  kiểm tra kết nối ws://127.0.0.1:6001/ws và các thông điệp joined,
  changed. Việc nội dung tự cập nhật riêng lẻ chưa đủ chứng minh
  WebSocket vì ứng dụng có cơ chế HTTP dự phòng.
- Thử đổi quyền B thành chỉ đọc hoặc thu hồi quyền để kiểm tra.

5.2. Kiểm tra offline
- Mở một ghi chú cá nhân không khóa khi đang có mạng.
- F12 > Network > chọn Offline.
- Chỉnh sửa nội dung, kiểm tra trạng thái lưu trên thiết bị.
- Chọn lại No throttling, chờ đồng bộ, tải lại trang và kiểm tra.
- Ghi chú được chia sẻ cần có kết nối mạng để kiểm tra quyền truy cập.

5.3. Kiểm thử tự động (không bắt buộc để khởi động ứng dụng)
- Chỉ chạy trên local, không chạy trên database hosting.
- Cấu hình phpunit.xml sử dụng SQLite trong bộ nhớ; cần pdo_sqlite.

    php artisan config:clear
    php artisan test
    node --test realtime/relay.test.mjs

======================================================================
6. XỬ LÝ MỘT SỐ LỖI THƯỜNG GẶP
======================================================================

- Không tìm thấy php, composer, node hoặc npm: kiểm tra cài đặt và PATH,
  sau đó mở lại Terminal.
- Lỗi kết nối database: kiểm tra MySQL đã bật, tên database, cổng và
  tài khoản trong .env; chạy php artisan optimize:clear.
- Lỗi Vite manifest: chạy npm install và npm run build.
- Lỗi gửi email: kiểm tra mật khẩu ứng dụng và kết nối SMTP bằng
  php artisan mail:check.
- Không kết nối WebSocket: kiểm tra Terminal 2, cổng 6001, APP_URL và
  kết quả realtime:setup. Khởi động lại cả Laravel và WebSocket sau
  khi thay đổi cấu hình realtime.
- Nút Chia sẻ chưa bấm được: dùng ghi chú cá nhân không khóa, có mạng,
  đợi trạng thái Đã lưu rồi thử lại.
- Giao diện chưa cập nhật: nhấn Ctrl+F5. Nếu cần, mở F12 > Application
  > Service Workers > Unregister rồi tải lại. Không xóa IndexedDB
  hoặc toàn bộ dữ liệu trình duyệt khi còn ghi chú chưa đồng bộ.

======================================================================