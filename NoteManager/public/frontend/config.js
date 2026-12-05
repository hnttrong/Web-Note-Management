// ============================================
// API & WebSocket Configuration
// ============================================
// API_BASE_URL: Dùng cùng origin (Laravel serve cả frontend + API)
// WS_BASE_URL: Sau khi deploy, thay bằng URL Railway WebSocket service

(function () {
    const isLocal = window.location.hostname === 'localhost'
        || window.location.hostname === '127.0.0.1';

    // API luôn cùng origin (Laravel serve frontend + API)
    window.API_BASE_URL = window.location.origin;

    // WebSocket mặc định dùng cùng host/port với trang hiện tại.
    // Nếu bạn cần chạy WS ở host/port khác, override giá trị này trong config.
    const wsScheme = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
    window.WS_BASE_URL = isLocal
        ? 'ws://localhost:6001'
        : `${wsScheme}//${window.location.host}`; // Production: proxy /ws to the WS service or override this URL.
})();
