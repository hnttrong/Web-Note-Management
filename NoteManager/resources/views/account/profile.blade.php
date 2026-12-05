@extends('layouts.app')
@section('title', 'Hồ sơ')
@section('content')
<div class="page-heading"><p class="eyebrow">TÀI KHOẢN</p><h1>Hồ sơ của bạn</h1></div>
<div class="two-column">
    <section class="panel"><h2>Thông tin cá nhân</h2>
        <div class="profile-preview">@if ($user->avatar_path)<img src="{{ route('profile.avatar') }}" alt="Ảnh đại diện của {{ $user->name }}">@else<span class="avatar-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>@endif<div><strong>{{ $user->name }}</strong><br><span class="muted">{{ $user->email }}</span></div></div>
        <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
            <label>Tên hiển thị<input name="name" value="{{ old('name', $user->name) }}" required maxlength="255"></label>
            <label>Email<input type="email" name="email" value="{{ old('email', $user->email) }}" required></label>
            <label>Ảnh đại diện <span class="muted small">PNG, JPG hoặc WebP, tối đa 2 MB</span><input type="file" name="avatar" accept="image/png,image/jpeg,image/webp"></label>
            <button class="primary" type="submit">Cập nhật hồ sơ</button>
        </form>
    </section>
    <section class="panel"><h2>Đổi mật khẩu</h2><p class="muted">Nhập mật khẩu hiện tại trước khi đặt mật khẩu mới.</p>
        <form method="post" action="{{ route('profile.password') }}">@csrf @method('PUT')
            <label>Mật khẩu hiện tại<input type="password" name="current_password" required autocomplete="current-password"></label>
            <label>Mật khẩu mới<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label>Nhập lại mật khẩu mới<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
            <button class="primary" type="submit">Đổi mật khẩu</button>
        </form>
    </section>
</div>
@endsection
