@extends('layouts.app')
@section('title', 'Nhãn')
@section('content')
<div class="page-heading"><p class="eyebrow">TỔ CHỨC GHI CHÚ</p><h1>Nhãn của bạn</h1><p class="muted">Tạo, đổi tên và xóa nhãn cá nhân.</p></div>
<section class="panel"><h2>Thêm nhãn</h2><form method="post" action="{{ route('labels.store') }}" class="inline-form">@csrf<label class="sr-only" for="new-label">Tên nhãn</label><input id="new-label" name="name" placeholder="Tên nhãn" required maxlength="80"><button class="primary" type="submit">Thêm nhãn</button></form></section>
<section class="panel label-section"><h2>Danh sách nhãn</h2>
    @forelse ($labels as $label)
        <div class="label-row"><form method="post" action="{{ route('labels.update', $label) }}" class="inline-form">@csrf @method('PUT')<label class="sr-only" for="label-{{ $label->id }}">Tên nhãn</label><input id="label-{{ $label->id }}" name="name" value="{{ $label->name }}" required maxlength="80"><button class="secondary" type="submit">Đổi tên</button></form><form method="post" action="{{ route('labels.destroy', $label) }}" onsubmit="return confirm('Xóa nhãn này? Ghi chú liên kết sẽ không bị xóa.');">@csrf @method('DELETE')<button class="danger" type="submit">Xóa</button></form></div>
    @empty <p class="muted">Bạn chưa có nhãn nào.</p> @endforelse
</section>
@endsection
