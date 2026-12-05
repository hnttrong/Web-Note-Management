@extends('layouts.app')
@section('title', 'Đăng nhập')
@section('page-class', 'auth-page')
@section('content')
<section class="panel auth-panel">
    <p class="eyebrow">CHÀO MỪNG TRỞ LẠI</p><h1>Đăng nhập</h1><p class="muted">Tiếp tục với những ghi chú của bạn.</p>
    <form method="post" action="{{ route('login') }}">@csrf
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
        <label>Mật khẩu<input type="password" name="password" required autocomplete="current-password"></label>
        <button class="primary full" type="submit">Đăng nhập</button>
    </form>
    <p class="footnote"><a href="{{ route('password.request') }}">Quên mật khẩu?</a></p>
    <p class="footnote">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký</a></p>
</section>
@endsection
