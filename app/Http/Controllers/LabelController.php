<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LabelController extends Controller
{
    public function index(Request $request): View
    {
        return view('labels.index', [
            'labels' => $request->user()->labels()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('labels')->where('user_id', $request->user()->id)],
        ]);

        $request->user()->labels()->create($data);

        return back()->with('status', 'Đã thêm nhãn.');
    }

    public function update(Request $request, int $label): RedirectResponse
    {
        $item = $request->user()->labels()->findOrFail($label);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('labels')->where('user_id', $request->user()->id)->ignore($item->id)],
        ]);

        $item->update($data);

        return back()->with('status', 'Đã đổi tên nhãn.');
    }

    public function destroy(Request $request, int $label): RedirectResponse
    {
        $request->user()->labels()->findOrFail($label)->delete();

        return back()->with('status', 'Đã xóa nhãn.');
    }
}
