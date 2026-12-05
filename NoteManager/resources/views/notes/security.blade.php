@extends('layouts.app')
@section('title', 'Bảo vệ ghi chú')
@section('content')
<div class="page-heading"><p class="eyebrow">GHI CHÚ #{{ $noteId }}</p><h1>Bảo vệ ghi chú</h1><p class="muted">Mật khẩu này chỉ dành cho ghi chú hiện tại, tách biệt với mật khẩu tài khoản.</p></div>
<p id="lock-feedback" class="notice" role="status" hidden></p>
@if (! $locked)
    <section class="panel security-panel"><h2>Đặt mật khẩu ghi chú</h2>
        <form data-lock-form method="post" action="{{ route('notes.lock.store', $noteId) }}">@csrf
            <label>Mật khẩu ghi chú<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label>Nhập lại mật khẩu<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
            <button class="primary" type="submit">Bật bảo vệ</button>
        </form>
    </section>
@else
    <div class="security-grid">
        <section class="panel"><h2>Mở khóa để xem hoặc sửa</h2>
            <form data-lock-form method="post" action="{{ route('notes.unlock', $noteId) }}">@csrf
                <label>Mật khẩu ghi chú<input type="password" name="password" required autocomplete="current-password"></label>
                <button class="primary" type="submit">Mở khóa</button>
            </form>
        </section>
        <section class="panel"><h2>Đổi mật khẩu</h2>
            <form data-lock-form data-method="PUT" method="post" action="{{ route('notes.lock.update', $noteId) }}">@csrf
                <label>Mật khẩu hiện tại<input type="password" name="current_password" required autocomplete="current-password"></label>
                <label>Mật khẩu mới<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
                <label>Nhập lại mật khẩu mới<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
                <button class="secondary" type="submit">Đổi mật khẩu</button>
            </form>
        </section>
        <section class="panel"><h2>Tắt bảo vệ</h2><p class="muted">Nhập mật khẩu hiện tại để xác nhận.</p>
            <form data-lock-form data-method="DELETE" method="post" action="{{ route('notes.lock.destroy', $noteId) }}">@csrf
                <label>Mật khẩu hiện tại<input type="password" name="current_password" required autocomplete="current-password"></label>
                <button class="danger" type="submit">Tắt bảo vệ</button>
            </form>
        </section>
    </div>
@endif
<p class="footnote"><a href="{{ route('home') }}">← Quay về trang chủ</a></p>
<script type="module">
import {load,store} from "/member2-assets/offline-db.js";
const accountId = @json(auth()->id());
const noteId = @json($noteId);
document.querySelectorAll('[data-lock-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const feedback = document.getElementById('lock-feedback');
        const payload = Object.fromEntries(new FormData(form).entries());
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const local = await load(`user:${accountId}`);
            if (local) {
                if ((local.pending || []).some(([id]) => id === noteId)) throw new Error('Hãy đồng bộ bản nháp ghi chú trước khi đổi bảo vệ.');
                local.notes = (local.notes || []).filter(n => n.id !== noteId);
                await store(`user:${accountId}`, local);
            }
            const response = await fetch(form.action, {
                method: form.dataset.method || 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': payload._token },
                credentials: 'same-origin',
                body: JSON.stringify(payload),
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Không thực hiện được thao tác.');
            }
            feedback.hidden = false;
            feedback.textContent = form.action.endsWith('/unlock') ? 'Đã mở khóa trong phiên này. Bạn có thể quay lại ghi chú.' : 'Đã cập nhật bảo vệ ghi chú.';
            form.reset();
            if (form.action.endsWith('/unlock')) window.location.assign(@json(route('home', ['note' => $noteId], false))); else window.location.reload();
        } catch (error) {
            feedback.hidden = false;
            feedback.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });
});
</script>
@endsection
