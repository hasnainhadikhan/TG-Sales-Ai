<?php

namespace App\Http\Controllers\Strategy;

use App\Http\Controllers\Controller;
use App\Models\StrategyGoal;
use App\Models\StrategyItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class StrategyController extends Controller
{
    private function ok($data, $code = 200)
    {
        return response()->json(['success' => true, 'data' => $data], $code);
    }

    // ── Goals ──
    public function goals()
    {
        return $this->ok(StrategyGoal::latest()->get());
    }

    public function storeGoal(Request $r)
    {
        $data = $r->validate([
            'title'        => ['required', 'string', 'max:255'],
            'priority'     => ['nullable', 'in:Low,Medium,High,Critical'],
            'target_date'  => ['nullable', 'date'],
            'target_value' => ['nullable', 'string', 'max:255'],
            'progress'     => ['nullable', 'integer', 'min:0', 'max:100'],
            'status'       => ['nullable', 'in:on-track,at-risk,behind'],
            'team'         => ['nullable', 'string', 'max:255'],
        ]);
        $data['user_id'] = optional($r->user())->id;

        return $this->ok(StrategyGoal::create($data), 201);
    }

    public function updateGoal(Request $r, $id)
    {
        $goal = StrategyGoal::findOrFail($id);
        $goal->update($r->only(['title', 'priority', 'target_date', 'target_value', 'progress', 'status', 'team']));
        return $this->ok($goal);
    }

    public function destroyGoal($id)
    {
        StrategyGoal::findOrFail($id)->delete();
        return $this->ok(['deleted' => true]);
    }

    // ── Module items (Vision, Values, Objectives, OKRs, KPIs, SOPs) ──
    public function items(Request $r)
    {
        $q = StrategyItem::query();
        if ($r->filled('module')) $q->where('module', $r->module);
        return $this->ok($q->latest()->get());
    }

    public function storeItem(Request $r)
    {
        $data = $r->validate([
            'module'  => ['required', 'string', 'max:255'],
            'label'   => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
        ]);
        $data['user_id'] = optional($r->user())->id;
        return $this->ok(StrategyItem::create($data), 201);
    }

    public function updateItem(Request $r, $id)
    {
        $item = StrategyItem::findOrFail($id);
        $item->update($r->only(['module', 'label', 'content']));
        return $this->ok($item);
    }

    public function destroyItem($id)
    {
        StrategyItem::findOrFail($id)->delete();
        return $this->ok(['deleted' => true]);
    }
}
