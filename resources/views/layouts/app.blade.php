<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Ghi chú') · Ghi chú</title>
    <link rel="stylesheet" href="{{ asset('css/app.css').'?v=6' }}">
    <link rel="stylesheet" href="{{ asset('css/navigation.css').'?v=6' }}">
</head>
<body>
    @include('layouts.navigation')
    @auth
        @if (! auth()->user()->hasVerifiedEmail())
            <aside class="verification" role="status">
                <span>Email chưa xác minh. Vui lòng kiểm tra hộp thư để kích hoạt tài khoản.</span>
                <form action="{{ route('verification.send') }}" method="post">@csrf<button type="submit">Gửi lại email</button></form>
            </aside>
        @endif
    @endauth
    <main class="page @yield('page-class')">
        @if (session('status')) <div class="notice" role="status">{{ session('status') }}</div> @endif
        @if (session('mail_error'))
            <div class="alert" role="alert">{{ session('mail_error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert" role="alert"><strong>Vui lòng kiểm tra lại:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        @yield('content')
    </main>
@auth
<script type="module">
import {load,clear} from '/member2-assets/offline-db.js';
const form = document.getElementById('accountLogout');
const connection = document.getElementById('connection');
function updateConnection(){ if(connection){connection.textContent=navigator.onLine?'● Có kết nối':'● Mất kết nối';connection.classList.toggle('offline',!navigator.onLine);} }
updateConnection(); window.addEventListener('online',updateConnection); window.addEventListener('offline',updateConnection);
form?.addEventListener('submit', async e => {
  e.preventDefault();
  try {
    const local = await load('user:{{ auth()->id() }}');
    if (local?.pending?.length) { alert('Hãy đồng bộ ghi chú trước khi đăng xuất.'); return; }
    await clear();
    form.submit();
  } catch { alert('Không thể xóa dữ liệu cục bộ. Vui lòng thử lại.'); }
});
</script>
@endauth
</body>
</html>
