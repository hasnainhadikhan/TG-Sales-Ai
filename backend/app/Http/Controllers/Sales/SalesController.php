<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\SalesTeam;
use App\Models\SalesPerson;
use App\Models\SalesQuote;
use App\Models\SalesActivity;
use App\Models\CrmRecord;
use App\Models\Commission;
use App\Models\Inquiry;
use App\Models\Costing;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    private function ok($data, $code = 200)
    {
        return response()->json(['success' => true, 'data' => $data], $code);
    }

    // ── Teams ──
    public function teams()               { return $this->ok(SalesTeam::latest()->get()); }
    public function storeTeam(Request $r)  { return $this->ok(SalesTeam::create($r->all()), 201); }

    // ── Persons ──
    public function persons()             { return $this->ok(SalesPerson::latest()->get()); }
    public function storePerson(Request $r){ return $this->ok(SalesPerson::create($r->all()), 201); }

    // ── Quotes / Deals ──
    public function quotes(Request $r)
    {
        $q = SalesQuote::query();
        if ($r->filled('stage')) $q->where('stage', $r->stage);
        if ($r->filled('search')) $q->where('title', 'like', "%{$r->search}%");
        return $this->ok($q->latest()->get());
    }
    public function storeQuote(Request $r) { return $this->ok(SalesQuote::create($r->all()), 201); }

    // ── Activities ──
    public function activities()          { return $this->ok(SalesActivity::latest()->get()); }
    public function storeActivity(Request $r){ return $this->ok(SalesActivity::create($r->all()), 201); }

    // ── CRM ──
    public function crm()                 { return $this->ok(CrmRecord::latest()->get()); }
    public function storeCrm(Request $r)  { return $this->ok(CrmRecord::create($r->all()), 201); }

    // ── Commissions ──
    public function commissions()         { return $this->ok(Commission::latest()->get()); }
    public function storeCommission(Request $r){ return $this->ok(Commission::create($r->all()), 201); }

    // ── Inquiries ──
    public function inquiries()           { return $this->ok(Inquiry::latest()->get()); }
    public function storeInquiry(Request $r){ return $this->ok(Inquiry::create($r->all()), 201); }

    // ── Sales-side Projects ──
    public function projects()            { return $this->ok(\App\Models\Project::latest()->get()); }
    public function storeProject(Request $r)
    {
        $data = $r->all();
        // Normalize any ISO datetime (e.g. "2026-07-03T11:59:18.000Z") to a plain date
        foreach (['start_date', 'end_date'] as $f) {
            if (!empty($data[$f])) $data[$f] = substr((string) $data[$f], 0, 10);
        }
        return $this->ok(\App\Models\Project::create($data), 201);
    }

    // ── Costing ──
    public function costing()             { return $this->ok(Costing::latest()->get()); }
    public function storeCosting(Request $r){ return $this->ok(Costing::create($r->all()), 201); }
}
