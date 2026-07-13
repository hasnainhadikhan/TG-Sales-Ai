<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\SalesTeam;
use App\Models\SalesPerson;
use App\Models\SalesQuote;
use App\Models\SalesActivity;
use App\Models\CrmRecord;
use App\Models\Commission;
use App\Models\Inquiry;
use App\Models\Client;
use App\Models\Estimate;
use App\Models\Project;
use App\Models\Task;
use App\Models\Deliverable;
use App\Models\ProjectInvoice;
use App\Models\ChartOfAccount;
use App\Models\Vendor;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\FixedCost;
use App\Models\CostCenter;
use App\Models\Budget;
use App\Models\Vacancy;
use App\Models\Applicant;
use App\Models\PerformanceReview;
use App\Models\Timesheet;
use App\Models\Leave;
use App\Models\Salary;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── Admin login ──
        User::updateOrCreate(['email' => 'admin@tg.local'], [
            'name' => 'TG Admin', 'password' => Hash::make('password'), 'role' => 'admin',
        ]);

        // ── Departments & Designations ──
        $deptNames = ['Sales', 'Engineering', 'Marketing', 'Finance', 'Human Resources', 'Operations'];
        $depts = [];
        foreach ($deptNames as $n) {
            $depts[$n] = Department::create(['name' => $n, 'code' => strtoupper(substr($n, 0, 3)), 'description' => "$n department"]);
        }
        $desigTitles = [
            'Sales' => ['Sales Executive', 'Sales Manager'],
            'Engineering' => ['Software Engineer', 'Tech Lead'],
            'Marketing' => ['Marketing Specialist', 'Marketing Head'],
            'Finance' => ['Accountant', 'Finance Manager'],
            'Human Resources' => ['HR Officer', 'HR Manager'],
            'Operations' => ['Ops Associate', 'Ops Manager'],
        ];
        $desigs = [];
        foreach ($desigTitles as $dept => $titles) {
            foreach ($titles as $j => $title) {
                $desigs[] = Designation::create([
                    'title' => $title, 'department_id' => $depts[$dept]->id,
                    'level' => $j === 0 ? 'Junior' : 'Senior',
                    'min_salary' => $j === 0 ? 60000 : 120000,
                    'max_salary' => $j === 0 ? 110000 : 250000,
                    'job_description' => "Responsible for $title duties.",
                ]);
            }
        }

        // ── Employees ──
        $firstNames = ['Ali', 'Sara', 'Bilal', 'Ayesha', 'Usman', 'Hina', 'Omar', 'Zara', 'Hassan', 'Fatima', 'Danish', 'Nida', 'Kamran', 'Mahnoor', 'Faisal'];
        $employees = [];
        foreach ($firstNames as $i => $fn) {
            $dept = array_values($depts)[$i % count($depts)];
            $employees[] = Employee::create([
                'first_name' => $fn, 'last_name' => 'Khan', 'email' => strtolower($fn) . $i . '@tg.local',
                'phone' => '+92300' . str_pad((string) $i, 7, '0', STR_PAD_LEFT),
                'department_id' => $dept->id, 'designation_id' => $desigs[$i % count($desigs)]->id,
                'manager_id' => $i > 3 ? $employees[1]->id : null,
                'hire_date' => now()->subMonths(rand(1, 40))->toDateString(),
                'status' => 'active', 'employment_type' => 'full_time',
                'base_salary' => rand(60, 220) * 1000,
                'skills' => [['name' => 'Communication', 'level' => rand(2, 5)], ['name' => 'Excel', 'level' => rand(2, 5)]],
            ]);
        }
        foreach (array_slice($employees, 0, 5) as $e) {
            Salary::create(['employee_id' => $e->id, 'amount' => $e->base_salary, 'effective_date' => $e->hire_date, 'type' => 'base']);
            Timesheet::create(['employee_id' => $e->id, 'date' => now()->subDay()->toDateString(), 'hours' => 8, 'task' => 'Development', 'status' => 'pending']);
            Leave::create(['employee_id' => $e->id, 'type' => 'annual', 'start_date' => now()->addDays(5)->toDateString(), 'end_date' => now()->addDays(7)->toDateString(), 'days' => 3, 'reason' => 'Family', 'status' => 'pending']);
        }

        // ── Recruitment ──
        $vac = Vacancy::create(['title' => 'Senior Software Engineer', 'department_id' => $depts['Engineering']->id, 'headcount' => 2, 'status' => 'open', 'description' => 'Build the CRM.', 'posted_date' => now()->toDateString()]);
        foreach (['Ahmed Raza', 'Sana Malik', 'Tariq Jamil'] as $k => $name) {
            Applicant::create(['vacancy_id' => $vac->id, 'name' => $name, 'email' => strtolower(str_replace(' ', '.', $name)) . '@mail.com', 'stage' => ['applied', 'screening', 'interview'][$k]]);
        }
        PerformanceReview::create(['employee_id' => $employees[0]->id, 'reviewer_id' => $employees[1]->id, 'period' => now()->format('Y') . '-H1', 'rating' => 4, 'strengths' => 'Reliable', 'improvements' => 'Delegation', 'goals' => 'Lead a project', 'status' => 'final']);

        // ── Sales ──
        $team = SalesTeam::create(['name' => 'North Region', 'region' => 'North', 'target' => 5000000]);
        $persons = [];
        foreach (['Ali Raza', 'Sana Iqbal', 'Bilal Ahmed'] as $pn) {
            $persons[] = SalesPerson::create(['name' => $pn, 'email' => strtolower(str_replace(' ', '.', $pn)) . '@tg.local', 'team_id' => $team->id, 'role' => 'Executive', 'quota' => 1500000, 'status' => 'active']);
        }
        $stages = ['Discovery', 'Qualified', 'Proposal', 'Negotiation', 'Closed Won'];
        $companies = ['Acme Corp', 'Globex', 'Initech', 'Umbrella', 'Stark Industries', 'Wayne Enterprises', 'Soylent', 'Hooli'];
        foreach ($companies as $i => $co) {
            $q = SalesQuote::create([
                'title' => "$co — CRM Implementation", 'client_name' => $co,
                'person_id' => $persons[$i % 3]->id, 'stage' => $stages[$i % 5],
                'value' => rand(200, 2000) * 1000, 'probability' => [20, 40, 60, 80, 100][$i % 5],
                'expected_close' => now()->addDays(rand(10, 90))->toDateString(), 'notes' => 'Warm lead.',
            ]);
            SalesActivity::create(['person_id' => $q->person_id, 'quote_id' => $q->id, 'type' => 'call', 'subject' => "Intro call with $co", 'activity_date' => now()->subDays(rand(1, 20)), 'outcome' => 'Positive']);
            if ($i % 5 === 4) {
                Commission::create(['person_id' => $q->person_id, 'quote_id' => $q->id, 'amount' => $q->value * 0.05, 'rate' => 5, 'status' => 'pending', 'period' => now()->format('Y-m')]);
            }
        }
        foreach (['Zeta Ltd', 'Omega Inc'] as $co) {
            CrmRecord::create(['company' => $co, 'contact_name' => 'Contact Person', 'email' => 'info@' . strtolower(str_replace(' ', '', $co)) . '.com', 'source' => 'Website', 'status' => 'new', 'owner_id' => $persons[0]->id]);
        }
        Inquiry::create(['name' => 'Website Visitor', 'email' => 'visitor@mail.com', 'company' => 'Prospect Co', 'message' => 'Interested in a demo.', 'status' => 'new']);

        // ── Clients & Projects ──
        $clients = [];
        foreach (['Acme Corp', 'Globex', 'Umbrella'] as $i => $cn) {
            $clients[] = Client::create([
                'name' => "$cn Contact", 'company' => $cn,
                'email' => 'client' . $i . '@' . strtolower(str_replace(' ', '', $cn)) . '.com',
                'phone' => '+9221' . rand(1000000, 9999999), 'address' => 'Karachi, PK',
                'portal_password' => Hash::make('portal123'), 'status' => 'active',
            ]);
        }
        foreach ($clients as $i => $client) {
            $est = Estimate::create(['client_id' => $client->id, 'title' => $client->company . ' Estimate', 'status' => 'approved', 'total' => rand(300, 1500) * 1000, 'valid_until' => now()->addDays(30)->toDateString(), 'line_items' => [['item' => 'Setup', 'amount' => 200000], ['item' => 'Development', 'amount' => 500000]]]);
            $proj = Project::create([
                'name' => $client->company . ' CRM Build', 'client_id' => $client->id, 'estimate_id' => $est->id,
                'status' => ['planning', 'active', 'completed'][$i % 3], 'start_date' => now()->subDays(30)->toDateString(),
                'end_date' => now()->addDays(60)->toDateString(), 'budget' => $est->total,
                'progress' => [10, 55, 100][$i % 3], 'manager_id' => $employees[1]->id, 'description' => 'End-to-end CRM delivery.',
            ]);
            foreach (['Discovery', 'Design', 'Development', 'Testing', 'Deployment'] as $o => $tn) {
                Task::create(['project_id' => $proj->id, 'name' => $tn, 'assignee_id' => $employees[$o % count($employees)]->id, 'status' => $o < 2 ? 'done' : 'in_progress', 'priority' => 'medium', 'start_date' => now()->subDays(20 - $o * 3)->toDateString(), 'due_date' => now()->addDays($o * 5)->toDateString(), 'progress' => $o < 2 ? 100 : 40, 'order' => $o, 'estimated_hours' => 40]);
            }
            Deliverable::create(['project_id' => $proj->id, 'name' => 'Phase 1 Handover', 'description' => 'Docs + demo', 'due_date' => now()->addDays(20)->toDateString(), 'status' => 'pending']);
            ProjectInvoice::create(['project_id' => $proj->id, 'number' => 'INV-' . (1000 + $i), 'amount' => $proj->budget * 0.5, 'tax' => $proj->budget * 0.05, 'total' => $proj->budget * 0.55, 'status' => $i === 0 ? 'paid' : 'sent', 'issue_date' => now()->subDays(10)->toDateString(), 'due_date' => now()->addDays(20)->toDateString(), 'paid_amount' => $i === 0 ? $proj->budget * 0.55 : 0]);
        }

        // ── Accounts ──
        $coa = [
            ['1000', 'Cash', 'asset'], ['1100', 'Accounts Receivable', 'asset'],
            ['2000', 'Accounts Payable', 'liability'], ['3000', 'Owner Equity', 'equity'],
            ['4000', 'Service Revenue', 'income'], ['5000', 'Salaries Expense', 'expense'],
            ['5100', 'Rent Expense', 'expense'], ['5200', 'Software Expense', 'expense'],
        ];
        foreach ($coa as $c) ChartOfAccount::create(['code' => $c[0], 'name' => $c[1], 'type' => $c[2], 'is_active' => true]);

        $cc = CostCenter::create(['name' => 'Head Office', 'code' => 'HO', 'department_id' => $depts['Operations']->id, 'budget' => 3000000]);
        foreach (['Office Rent' => 250000, 'Internet' => 30000, 'SaaS Tools' => 80000] as $name => $amt) {
            FixedCost::create(['name' => $name, 'category' => 'Overhead', 'amount' => $amt, 'frequency' => 'monthly', 'cost_center_id' => $cc->id, 'active' => true]);
        }
        foreach (['Cloud Hosting', 'Design Agency', 'Legal Services'] as $vn) {
            $v = Vendor::create(['name' => $vn, 'email' => strtolower(str_replace(' ', '', $vn)) . '@vendor.com', 'phone' => '+9221' . rand(1000000, 9999999), 'payment_terms' => 'Net 30', 'status' => 'active']);
            Bill::create(['vendor_id' => $v->id, 'number' => 'BILL-' . rand(100, 999), 'amount' => rand(50, 300) * 1000, 'tax' => 5000, 'total' => rand(55, 305) * 1000, 'status' => 'unpaid', 'issue_date' => now()->subDays(15)->toDateString(), 'due_date' => now()->addDays(15)->toDateString()]);
        }
        foreach (array_slice($employees, 0, 4) as $e) {
            Expense::create(['employee_id' => $e->id, 'category' => 'Travel', 'amount' => rand(5, 40) * 1000, 'description' => 'Client visit', 'expense_date' => now()->subDays(rand(1, 20))->toDateString(), 'status' => 'pending']);
        }
        Budget::create(['cost_center_id' => $cc->id, 'period' => now()->format('Y-m'), 'amount' => 3000000, 'notes' => 'Monthly operating budget']);

        $this->command->info('Seeded demo data. Login: admin@tg.local / password');
    }
}
