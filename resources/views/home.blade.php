@extends('layouts.app')
@section('title', 'Trang chủ')
@section('content')
<section class="welcome"><p class="eyebrow">KHÔNG GIAN CỦA BẠN</p><h1>Xin chào, {{ auth()->user()->name }}</h1><p class="muted">Quản lý tài khoản và nhãn của bạn tại đây. Khu vực ghi chú sẽ được ghép vào trang này.</p>
    <div class="quick-links"><a class="panel quick-link" href="{{ route('labels.index') }}"><strong>Nhãn</strong><span>Sắp xếp các nhãn cá nhân →</span></a><a class="panel quick-link" href="{{ route('profile.show') }}"><strong>Hồ sơ</strong><span>Xem và cập nhật tài khoản →</span></a></div>
</section>
@endsection
