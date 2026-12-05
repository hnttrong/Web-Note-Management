<header class="shared-nav">
    <a class="shared-brand" href="{{ route('home') }}"><span class="shared-mark">✎</span> Ghi chú</a>
    @if ($homeShell ?? false)
        <nav aria-label="Điều hướng chính"><span id="connection" class="shared-connection" role="status">Đang kết nối…</span><span id="account"></span><a href="{{ route('home') }}" aria-current="page">Trang chủ</a><a id="labelsLink" href="{{ route('labels.index') }}" hidden>Nhãn</a><a id="profileLink" href="{{ route('profile.show') }}" hidden>Hồ sơ</a><button id="notificationButton" type="button" aria-expanded="false" aria-controls="notificationPanel" hidden>Thông báo <span id="notificationBadge" class="tv3-badge" hidden>0</span></button><button id="logout" hidden>Đăng xuất</button></nav>
    @elseif (auth()->check())
        <nav aria-label="Điều hướng chính"><span id="connection" class="shared-connection" role="status">Đang kết nối…</span><span id="account">{{ auth()->user()->display_name }}</span><a href="{{ route('home') }}">Trang chủ</a><a href="{{ route('labels.index') }}" {{ request()->routeIs('labels.*') ? 'aria-current=page' : '' }}>Nhãn</a><a href="{{ route('profile.show') }}" {{ request()->routeIs('profile.*') ? 'aria-current=page' : '' }}>Hồ sơ</a><form id="accountLogout" action="{{ route('logout') }}" method="post">@csrf<button type="submit">Đăng xuất</button></form></nav>
    @endif
</header>
