@extends('layouts.app')
@section('title', 'Đặt lại mật khẩu')
@section('page-class', 'auth-page')
@section('content')
<section class="panel auth-panel">
    <p class="eyebrow">KHÔI PHỤC</p><h1>Đặt lại mật khẩu</h1>
    <form method="post" action="{{ route('password.update') }}">@csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label>Email<input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email"></label>
        <label>Mật khẩu mới<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <label>Nhập lại mật khẩu mới<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
        <button class="primary full" type="submit">Đặt lại mật khẩu</button>
    </form>
</section>
@endsection
