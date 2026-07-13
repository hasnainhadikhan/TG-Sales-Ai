<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Salary;
use App\Models\Timesheet;
use App\Models\Leave;
use App\Models\Vacancy;
use App\Models\Applicant;
use App\Models\PerformanceReview;
use Illuminate\Http\Request;

class HrController extends Controller
{
    private function ok($data, $code = 200) { return response()->json(['success' => true, 'data' => $data], $code); }

    // ── Employees ──
    public function employees(Request $r)
    {
        $q = Employee::query();
        if ($r->filled('department_id')) $q->where('department_id', $r->department_id);
        if ($r->filled('search')) $q->where(fn($w) => $w->where('first_name','like',"%{$r->search}%")->orWhere('last_name','like',"%{$r->search}%")->orWhere('email','like',"%{$r->search}%"));
        return $this->ok($q->latest()->get());
    }
    public function employee($id)              { return $this->ok(Employee::findOrFail($id)); }
    public function storeEmployee(Request $r)
    {
        $data = $r->validate([
            'first_name'  => ['required', 'string', 'max:255'],
            'last_name'   => ['nullable', 'string', 'max:255'],
            'email'       => ['required', 'email', 'unique:employees,email'],
            'phone'       => ['nullable', 'string', 'max:50'],
            'department'  => ['nullable', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
            'hire_date'   => ['nullable', 'date'],
            'status'      => ['nullable', 'in:active,on_leave,terminated'],
            'base_salary' => ['nullable', 'numeric', 'min:0'],
        ]);
        return $this->ok(Employee::create($data), 201);
    }
    public function updateEmployee(Request $r, $id){ $e = Employee::findOrFail($id); $e->update($r->all()); return $this->ok($e); }
    public function destroyEmployee($id)       { Employee::findOrFail($id)->delete(); return $this->ok(['deleted' => true]); }
    public function updateSkills(Request $r, $id){ $e = Employee::findOrFail($id); $e->update(['skills' => $r->input('skills', [])]); return $this->ok($e); }
    public function salaryHistory($id)         { return $this->ok(Salary::where('employee_id', $id)->orderByDesc('effective_date')->get()); }

    // ── Departments ──
    public function departments()             { return $this->ok(Department::all()); }
    public function storeDepartment(Request $r){ return $this->ok(Department::create($r->all()), 201); }
    public function updateDepartment(Request $r, $id){ $d = Department::findOrFail($id); $d->update($r->all()); return $this->ok($d); }
    public function destroyDepartment($id)    { Department::findOrFail($id)->delete(); return $this->ok(['deleted' => true]); }

    // ── Designations ──
    public function designations()            { return $this->ok(Designation::all()); }
    public function storeDesignation(Request $r){ return $this->ok(Designation::create($r->all()), 201); }
    public function updateDesignation(Request $r, $id){ $d = Designation::findOrFail($id); $d->update($r->all()); return $this->ok($d); }

    // ── Organigram (tree from manager_id) ──
    public function organigram()
    {
        $all = Employee::get(['id','first_name','last_name','designation_id','manager_id']);
        $build = function ($managerId) use (&$build, $all) {
            return $all->where('manager_id', $managerId)->map(fn($e) => [
                'id' => $e->id,
                'name' => trim($e->first_name.' '.$e->last_name),
                'children' => $build($e->id),
            ])->values();
        };
        return $this->ok($build(null));
    }

    // ── Timesheets ──
    public function timesheets(Request $r)
    {
        $q = Timesheet::query();
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('employee_id')) $q->where('employee_id', $r->employee_id);
        return $this->ok($q->latest('date')->get());
    }
    public function myTimesheets(Request $r)   { return $this->ok(Timesheet::where('employee_id', optional($r->user())->employee_id)->latest('date')->get()); }
    public function storeTimesheet(Request $r) { return $this->ok(Timesheet::create($r->all()), 201); }
    public function updateTimesheet(Request $r, $id){ $t = Timesheet::findOrFail($id); $t->update($r->all()); return $this->ok($t); }
    public function approveTimesheet($id)      { $t = Timesheet::findOrFail($id); $t->update(['status' => 'approved']); return $this->ok($t); }
    public function rejectTimesheet(Request $r, $id){ $t = Timesheet::findOrFail($id); $t->update(['status' => 'rejected', 'reject_reason' => $r->input('reason')]); return $this->ok($t); }

    // ── Leaves ──
    public function leaves(Request $r)         { $q = Leave::query(); if ($r->filled('status')) $q->where('status', $r->status); return $this->ok($q->latest()->get()); }
    public function myLeaves(Request $r)       { return $this->ok(Leave::where('employee_id', optional($r->user())->employee_id)->latest()->get()); }
    public function requestLeave(Request $r)   { return $this->ok(Leave::create($r->all()), 201); }
    public function approveLeave($id)          { $l = Leave::findOrFail($id); $l->update(['status' => 'approved']); return $this->ok($l); }
    public function rejectLeave($id)           { $l = Leave::findOrFail($id); $l->update(['status' => 'rejected']); return $this->ok($l); }

    // ── Salaries ──
    public function storeSalary(Request $r)    { return $this->ok(Salary::create($r->all()), 201); }

    // ── Recruitment ──
    public function vacancies(Request $r)      { $q = Vacancy::query(); if ($r->filled('status')) $q->where('status', $r->status); return $this->ok($q->latest()->get()); }
    public function storeVacancy(Request $r)   { return $this->ok(Vacancy::create($r->all()), 201); }
    public function updateVacancy(Request $r, $id){ $v = Vacancy::findOrFail($id); $v->update($r->all()); return $this->ok($v); }
    public function applicants($vacancyId)     { return $this->ok(Applicant::where('vacancy_id', $vacancyId)->latest()->get()); }
    public function storeApplicant(Request $r) { return $this->ok(Applicant::create($r->all()), 201); }
    public function updateApplicantStage(Request $r, $id){ $a = Applicant::findOrFail($id); $a->update(['stage' => $r->input('stage')]); return $this->ok($a); }

    // ── Performance ──
    public function reviews(Request $r)        { $q = PerformanceReview::query(); if ($r->filled('employee_id')) $q->where('employee_id', $r->employee_id); return $this->ok($q->latest()->get()); }
    public function storeReview(Request $r)    { return $this->ok(PerformanceReview::create($r->all()), 201); }
    public function updateReview(Request $r, $id){ $rev = PerformanceReview::findOrFail($id); $rev->update($r->all()); return $this->ok($rev); }

    // ── Skills gap ──
    public function skillsGap($employeeId)
    {
        $e = Employee::findOrFail($employeeId);
        $required = optional(Designation::find($e->designation_id))->job_description;
        return $this->ok([
            'employee_id' => $e->id,
            'skills' => $e->skills ?? [],
            'required_reference' => $required,
        ]);
    }
    public function deptSkillsGap($deptId)
    {
        $emps = Employee::where('department_id', $deptId)->get(['id','first_name','last_name','skills']);
        return $this->ok($emps);
    }
}
