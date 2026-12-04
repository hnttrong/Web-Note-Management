@extends('layouts.app')
@section('title', 'Đăng ký')
@section('page-class', 'auth-page')
@section('content')
<section class="panel auth-panel">
    <p class="eyebrow">BẮT ĐẦU</p><h1>Tạo tài khoản</h1><p class="muted">Lưu và sắp xếp ghi chú của bạn tại một nơi.</p>
    <form method="post" action="{{ route('register') }}">@csrf
        <label>Tên hiển thị<input name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name"></label>
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
        <label>Mật khẩu<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <label>Nhập lại mật khẩu<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
        <button class="primary full" type="submit">Đăng ký</button>
    </form>
    <p class="footnote">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></p>
</section>
@endsection
