<?php

namespace App\Http\Controllers;

use App\Models\AutoReplyRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AutoReplyController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => AutoReplyRule::query()->with('keywords')->orderBy('priority')->paginate(30)]);
    }

    public function show(AutoReplyRule $autoReplyRule): JsonResponse
    {
        return response()->json(['data' => $autoReplyRule->load('keywords')]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $rule = DB::transaction(function () use ($data) {
            $rule = AutoReplyRule::query()->create(collect($data)->except('keywords')->all());
            $this->syncKeywords($rule, $data['keywords']);

            return $rule->load('keywords');
        });

        return response()->json(['data' => $rule], 201);
    }

    public function update(Request $request, AutoReplyRule $autoReplyRule): JsonResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($autoReplyRule, $data) {
            $autoReplyRule->update(collect($data)->except('keywords')->all());
            $autoReplyRule->keywords()->delete();
            $this->syncKeywords($autoReplyRule, $data['keywords']);
        });

        return response()->json(['data' => $autoReplyRule->load('keywords')]);
    }

    public function destroy(AutoReplyRule $autoReplyRule): JsonResponse
    {
        $autoReplyRule->delete();

        return response()->json(status: 204);
    }

    private function validated(Request $request): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:255'], 'response' => ['required', 'string', 'max:2000'], 'priority' => ['required', 'integer', 'min:0'], 'is_active' => ['required', 'boolean'], 'keywords' => ['required', 'array', 'min:1'], 'keywords.*' => ['required', 'string', 'max:255']]);
    }

    private function syncKeywords(AutoReplyRule $rule, array $keywords): void
    {
        foreach (array_unique($keywords) as $keyword) {
            $rule->keywords()->create(['keyword' => $keyword, 'normalized_keyword' => Str::of($keyword)->lower()->squish()->toString()]);
        }
    }
}
