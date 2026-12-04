@extends('layouts.app')
@section('title', 'Quên mật khẩu')
@section('page-class', 'auth-page')
@section('content')
<section class="panel auth-panel">
    <p class="eyebrow">KHÔI PHỤC</p><h1>Quên mật khẩu</h1><p class="muted">Nhập email để nhận liên kết đặt lại mật khẩu.</p>
    <form method="post" action="{{ route('password.email') }}">@csrf
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
        <button class="primary full" type="submit">Gửi liên kết</button>
    </form>
    <p class="footnote"><a href="{{ route('login') }}">Quay lại đăng nhập</a></p>
</section>
@endsection
