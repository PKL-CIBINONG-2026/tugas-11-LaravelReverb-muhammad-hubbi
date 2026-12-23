<?php

namespace App\Http\Controllers;

use App\Models\AutoReply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AutoReplyController extends Controller
{
    public function index(): View
    {
        $autoReplies = AutoReply::query()->with('keywords')->orderByDesc('priority')->latest()->get();
        $editingAutoReply = request()->integer('edit') > 0
            ? AutoReply::query()->with('keywords')->findOrFail(request()->integer('edit'))
            : null;

        return view('auto-replies.index', compact('autoReplies', 'editingAutoReply'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'response' => ['required', 'string', 'max:5000'],
            'keywords' => ['required', 'string', 'max:2000'],
            'priority' => ['required', 'integer', 'min:0', 'max:1000000', Rule::unique('auto_replies', 'priority')],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'priority.required' => 'Prioritas wajib diisi.',
            'priority.integer' => 'Prioritas harus berupa angka bulat.',
            'priority.min' => 'Prioritas tidak boleh kurang dari 0.',
            'priority.max' => 'Prioritas tidak boleh lebih dari 1.000.000.',
            'priority.unique' => 'Prioritas ini sudah digunakan oleh auto-reply lain. Pilih angka prioritas yang berbeda.',
        ]);

        DB::transaction(function () use ($data, $request): void {
            $autoReply = AutoReply::query()->create([
                'response' => trim($data['response']),
                'priority' => $data['priority'],
                'is_active' => $request->boolean('is_active'),
            ]);
            $autoReply->keywords()->createMany($this->keywordsFrom($data['keywords']));
        });

        return redirect()->route('agent.auto-replies')->with('status', 'Auto-reply berhasil ditambahkan.');
    }

    public function update(Request $request, AutoReply $autoReply): RedirectResponse
    {
        $data = $request->validate([
            'response' => ['required', 'string', 'max:5000'],
            'keywords' => ['required', 'string', 'max:2000'],
            'priority' => ['required', 'integer', 'min:0', 'max:1000000', Rule::unique('auto_replies', 'priority')->ignore($autoReply->id)],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'priority.required' => 'Prioritas wajib diisi.',
            'priority.integer' => 'Prioritas harus berupa angka bulat.',
            'priority.min' => 'Prioritas tidak boleh kurang dari 0.',
            'priority.max' => 'Prioritas tidak boleh lebih dari 1.000.000.',
            'priority.unique' => 'Prioritas ini sudah digunakan oleh auto-reply lain. Pilih angka prioritas yang berbeda.',
        ]);
        $keywords = $this->keywordsFrom($data['keywords']);
        $duplicates = AutoReply::query()->whereHas('keywords', fn ($query) => $query->whereIn('keyword', array_column($keywords, 'keyword')))->whereKeyNot($autoReply->getKey())->exists();

        if ($duplicates) {
            return back()->withErrors(['keywords' => 'Keyword sudah dipakai oleh auto-reply lain.'])->withInput();
        }

        DB::transaction(function () use ($autoReply, $data, $keywords, $request): void {
            $autoReply->update([
                'response' => trim($data['response']),
                'priority' => $data['priority'],
                'is_active' => $request->boolean('is_active'),
            ]);
            $autoReply->keywords()->delete();
            $autoReply->keywords()->createMany($keywords);
        });

        return redirect()->route('agent.auto-replies')->with('status', 'Auto-reply berhasil diperbarui.');
    }

    public function destroy(AutoReply $autoReply): RedirectResponse
    {
        $autoReply->delete();

        return redirect()->route('agent.auto-replies')->with('status', 'Auto-reply berhasil dihapus.');
    }

    /** @return array<int, array{keyword: string}> */
    private function keywordsFrom(string $keywords): array
    {
        $normalizedKeywords = array_values(array_unique(array_filter(array_map(
            static fn (string $keyword): string => mb_strtolower(trim($keyword)),
            preg_split('/[,\r\n]+/', $keywords) ?: [],
        ))));

        abort_if($normalizedKeywords === [], 422, 'Minimal satu keyword wajib diisi.');
        abort_if(count($normalizedKeywords) > 50, 422, 'Maksimal 50 keyword per auto-reply.');

        return array_map(static fn (string $keyword): array => ['keyword' => $keyword], $normalizedKeywords);
    }
}
