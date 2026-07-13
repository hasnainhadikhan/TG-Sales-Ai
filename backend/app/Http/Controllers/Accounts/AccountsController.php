<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\Vendor;
use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\Expense;
use App\Models\FixedCost;
use App\Models\CostCenter;
use App\Models\Budget;
use App\Models\ProjectInvoice;
use App\Models\AccountInvoice;
use App\Models\Employee;
use App\Models\Project;
use Illuminate\Http\Request;

class AccountsController extends Controller
{
    private function ok($data, $code = 200) { return response()->json(['success' => true, 'data' => $data], $code); }

    // ── Chart of Accounts ──
    public function accounts()                 { return $this->ok(ChartOfAccount::orderBy('code')->get()); }
    public function storeAccount(Request $r)   { return $this->ok(ChartOfAccount::create($r->all()), 201); }
    public function updateAccount(Request $r, $id){ $a = ChartOfAccount::findOrFail($id); $a->update($r->all()); return $this->ok($a); }
    public function destroyAccount($id)        { ChartOfAccount::findOrFail($id)->delete(); return $this->ok(['deleted' => true]); }

    // ── Vendors ──
    public function vendors(Request $r)        { $q = Vendor::query(); if ($r->filled('search')) $q->where('name','like',"%{$r->search}%"); return $this->ok($q->latest()->get()); }
    public function storeVendor(Request $r)    { return $this->ok(Vendor::create($r->all()), 201); }
    public function updateVendor(Request $r, $id){ $v = Vendor::findOrFail($id); $v->update($r->all()); return $this->ok($v); }
    public function destroyVendor($id)         { Vendor::findOrFail($id)->delete(); return $this->ok(['deleted' => true]); }

    // ── Bills (AP) ──
    public function bills(Request $r)          { $q = Bill::query(); if ($r->filled('status')) $q->where('status', $r->status); return $this->ok($q->latest()->get()); }
    public function bill($id)                  { return $this->ok(Bill::findOrFail($id)); }
    public function storeBill(Request $r)      { return $this->ok(Bill::create($r->all()), 201); }
    public function updateBill(Request $r, $id){ $b = Bill::findOrFail($id); $b->update($r->all()); return $this->ok($b); }
    public function payBill(Request $r, $id)
    {
        $b = Bill::findOrFail($id);
        $pay = BillPayment::create(['bill_id' => $b->id, 'amount' => $r->input('amount', 0), 'method' => $r->input('method'), 'paid_at' => now(), 'reference' => $r->input('reference')]);
        $b->paid_amount += $pay->amount;
        $b->status = $b->paid_amount >= $b->total ? 'paid' : 'partial';
        $b->save();
        return $this->ok($b);
    }

    // ── Invoices (AR) ──
    public function invoices()                 { return $this->ok(AccountInvoice::latest()->get()); }

    public function storeInvoice(Request $r)
    {
        $data = $r->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'amount'      => ['required', 'numeric', 'min:0'],
            'status'      => ['nullable', 'string', 'max:50'],
            'terms'       => ['nullable', 'string', 'max:50'],
            'due_date'    => ['nullable', 'date'],
            'issue_date'  => ['nullable', 'date'],
        ]);
        $data['number'] = 'INV-' . str_pad((string) (AccountInvoice::max('id') + 1), 4, '0', STR_PAD_LEFT);
        $data['status'] = $data['status'] ?? 'pending';
        $data['issue_date'] = $data['issue_date'] ?? now()->toDateString();
        $data['user_id'] = optional($r->user())->id;
        return $this->ok(AccountInvoice::create($data), 201);
    }
    public function arAging()
    {
        $rows = ProjectInvoice::whereIn('status', ['sent', 'partial', 'overdue'])->get();
        return $this->ok($this->aging($rows, 'due_date', fn($r) => $r->total - $r->paid_amount));
    }
    public function apAging()
    {
        $rows = Bill::whereIn('status', ['unpaid', 'partial', 'overdue'])->get();
        return $this->ok($this->aging($rows, 'due_date', fn($r) => $r->total - $r->paid_amount));
    }
    private function aging($rows, $dateField, $balanceFn)
    {
        $buckets = ['current' => 0, '1_30' => 0, '31_60' => 0, '61_90' => 0, '90_plus' => 0];
        foreach ($rows as $row) {
            $bal = $balanceFn($row);
            $days = $row->$dateField ? now()->diffInDays($row->$dateField, false) * -1 : 0;
            if ($days <= 0)      $buckets['current'] += $bal;
            elseif ($days <= 30) $buckets['1_30']    += $bal;
            elseif ($days <= 60) $buckets['31_60']   += $bal;
            elseif ($days <= 90) $buckets['61_90']   += $bal;
            else                 $buckets['90_plus'] += $bal;
        }
        return $buckets;
    }

    // ── Expenses ──
    public function expenses(Request $r)       { $q = Expense::query(); if ($r->filled('status')) $q->where('status', $r->status); return $this->ok($q->latest()->get()); }
    public function myExpenses(Request $r)     { return $this->ok(Expense::where('employee_id', optional($r->user())->employee_id)->latest()->get()); }
    public function storeExpense(Request $r)   { return $this->ok(Expense::create($r->all()), 201); }
    public function updateExpense(Request $r, $id){ $e = Expense::findOrFail($id); $e->update($r->all()); return $this->ok($e); }
    public function approveExpense($id)        { $e = Expense::findOrFail($id); $e->update(['status' => 'approved']); return $this->ok($e); }
    public function rejectExpense($id)         { $e = Expense::findOrFail($id); $e->update(['status' => 'rejected']); return $this->ok($e); }
    public function uploadReceipt(Request $r, $id)
    {
        $e = Expense::findOrFail($id);
        $path = $r->file('receipt') ? $r->file('receipt')->store('receipts', 'public') : null;
        $e->update(['receipt_path' => $path]);
        return $this->ok($e);
    }

    // ── Fixed Costs ──
    public function fixedCosts()               { return $this->ok(FixedCost::all()); }
    public function storeFixedCost(Request $r) { return $this->ok(FixedCost::create($r->all()), 201); }
    public function updateFixedCost(Request $r, $id){ $f = FixedCost::findOrFail($id); $f->update($r->all()); return $this->ok($f); }
    public function destroyFixedCost($id)      { FixedCost::findOrFail($id)->delete(); return $this->ok(['deleted' => true]); }

    // ── Cost Centers ──
    public function costCenters()              { return $this->ok(CostCenter::all()); }
    public function storeCostCenter(Request $r){ return $this->ok(CostCenter::create($r->all()), 201); }
    public function updateCostCenter(Request $r, $id){ $c = CostCenter::findOrFail($id); $c->update($r->all()); return $this->ok($c); }

    // ── Budgets ──
    public function budgets(Request $r)        { $q = Budget::query(); if ($r->filled('period')) $q->where('period', $r->period); return $this->ok($q->get()); }
    public function storeBudget(Request $r)    { return $this->ok(Budget::create($r->all()), 201); }
    public function updateBudget(Request $r, $id){ $b = Budget::findOrFail($id); $b->update($r->all()); return $this->ok($b); }
    public function budgetVsActual(Request $r)
    {
        $budgets = Budget::when($r->filled('period'), fn($q) => $q->where('period', $r->period))->get();
        $actual = Expense::where('status', 'approved')->sum('amount');
        return $this->ok([
            'budgeted' => $budgets->sum('amount'),
            'actual'   => $actual,
            'lines'    => $budgets,
        ]);
    }

    // ── P&L ──
    public function companyPnL(Request $r)
    {
        $income = ProjectInvoice::sum('total');
        $expense = Expense::where('status', 'approved')->sum('amount') + Bill::sum('total') + FixedCost::sum('amount');
        return $this->ok(['income' => $income, 'expense' => $expense, 'net' => $income - $expense]);
    }
    public function projectPnL($id)
    {
        $income = ProjectInvoice::where('project_id', $id)->sum('total');
        $expense = Expense::where('project_id', $id)->sum('amount');
        return $this->ok(['project_id' => (int)$id, 'income' => $income, 'expense' => $expense, 'net' => $income - $expense]);
    }
    public function employeePnL($id)
    {
        $emp = Employee::find($id);
        $cost = $emp ? $emp->base_salary : 0;
        return $this->ok(['employee_id' => (int)$id, 'cost' => $cost]);
    }
    public function monthlyPnL()
    {
        return $this->ok(collect(range(0, 5))->map(function ($m) {
            $month = now()->subMonths($m)->format('Y-m');
            return [
                'month'   => $month,
                'income'  => (float) ProjectInvoice::whereRaw("DATE_FORMAT(issue_date,'%Y-%m') = ?", [$month])->sum('total'),
                'expense' => (float) Expense::whereRaw("DATE_FORMAT(expense_date,'%Y-%m') = ?", [$month])->sum('amount'),
            ];
        })->reverse()->values());
    }

    // ── Cost calculations ──
    public function employeeHourlyCost(Request $r, $id)
    {
        $emp = Employee::findOrFail($id);
        $hourly = $emp->base_salary > 0 ? round($emp->base_salary / 22 / 8, 2) : 0;
        return $this->ok(['employee_id' => (int)$id, 'hourly_cost' => $hourly, 'month' => $r->input('month')]);
    }
    public function orgOverheadHourly(Request $r)
    {
        $fixed = FixedCost::where('active', true)->sum('amount');
        $headcount = max(Employee::where('status', 'active')->count(), 1);
        return $this->ok(['overhead_hourly' => round($fixed / $headcount / 22 / 8, 2), 'month' => $r->input('month')]);
    }
    public function projectTrueCost($id)
    {
        $expenses = Expense::where('project_id', $id)->sum('amount');
        return $this->ok(['project_id' => (int)$id, 'true_cost' => $expenses]);
    }
}
