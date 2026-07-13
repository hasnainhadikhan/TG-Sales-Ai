# TG Sales Ai — Backend Specification (Laravel + MySQL/phpMyAdmin)

This document is the complete build spec for the backend that powers the **TG Sales Ai**
React/Vite frontend. It is derived directly from the API contract already defined in
`src/services/*.js`. Build the backend to match this document and the entire website becomes
dynamic with **no frontend rewrite required** (only an `.env` value + response envelope).

---

## 1. Architecture Overview

```
┌────────────────────────┐        HTTP/JSON (/api)        ┌────────────────────────┐
│   React + Vite (SPA)    │  ───────────────────────────▶ │   Laravel 11 REST API   │
│   TG-Sales-Ai/          │  ◀─────────────────────────── │   (Sanctum auth)        │
│   axios → VITE_API_URL  │        { "data": ... }         │                         │
└────────────────────────┘                                 └───────────┬────────────┘
                                                                        │ Eloquent
                                                                        ▼
                                                            ┌────────────────────────┐
                                                            │  MySQL / MariaDB        │
                                                            │  managed via phpMyAdmin │
                                                            └────────────────────────┘
```

- **Frontend**: React 19, Vite 8, axios, react-router 7. Already written. Base URL comes from
  `import.meta.env.VITE_API_URL || '/api'` (see `src/services/api.js`).
- **Backend**: Laravel 11 (PHP 8.2+), Sanctum for token auth, Eloquent ORM.
- **Database**: MySQL 8 / MariaDB 10.6+, administered through **phpMyAdmin**.
- **AI**: `/api/ai/*` endpoints proxy to the Claude API (Anthropic) — never call the model from
  the browser (keeps the API key server-side).

### Response envelope (IMPORTANT)

The frontend hook `src/hooks/useApi.js` unwraps responses as:

```js
const payload = res.data?.data ?? res.data;
```

So **every** successful list/detail response should be wrapped:

```json
{ "data": <payload>, "message": "optional", "meta": { "pagination": ... } }
```

On error, return non-2xx with:

```json
{ "message": "Human readable error", "errors": { "field": ["..."] } }
```

The frontend reads `err.response?.data?.message`.

---

## 2. Prerequisites

| Tool         | Version        | Notes                                    |
|--------------|----------------|------------------------------------------|
| PHP          | 8.2+           | with `pdo_mysql`, `mbstring`, `gd`, `zip`|
| Composer     | 2.x            |                                          |
| MySQL/MariaDB| 8.0 / 10.6+    | phpMyAdmin as the admin UI               |
| Node         | 18+            | frontend already scaffolded              |
| XAMPP/Laragon/MAMP | any     | easiest way to get MySQL + phpMyAdmin    |

> On XAMPP: phpMyAdmin lives at `http://localhost/phpmyadmin`. Start **Apache** + **MySQL**
> from the XAMPP control panel.

---

## 3. Setup — Step by Step

### 3.1 Create the Laravel project

```bash
cd "/home/t/Desktop/Main-CRM "
composer create-project laravel/laravel backend
cd backend
composer require laravel/sanctum
php artisan install:api        # publishes Sanctum config + api routes
```

Folder layout after this:

```
Main-CRM /
├── TG-Sales-Ai/        # existing React frontend
└── backend/            # new Laravel API
```

### 3.2 Create the database in phpMyAdmin

1. Open `http://localhost/phpmyadmin`.
2. **New** → Database name: `tg_sales_ai` → Collation: `utf8mb4_unicode_ci` → **Create**.
3. (Optional) create a dedicated user under **User accounts → Add user account**:
   - Username: `tg_app`, Host: `localhost`, Password: `<pick one>`
   - Grant **all privileges** on `tg_sales_ai`.

### 3.3 Configure `backend/.env`

```dotenv
APP_NAME="TG Sales Ai"
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tg_sales_ai
DB_USERNAME=root          # or tg_app
DB_PASSWORD=              # your MySQL password

# Sanctum / CORS — allow the Vite dev server
SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173
SESSION_DOMAIN=localhost

# AI (server-side only)
ANTHROPIC_API_KEY=sk-ant-xxxxx
ANTHROPIC_MODEL=claude-sonnet-5
```

### 3.4 CORS

Edit `config/cors.php`:

```php
'paths' => ['api/*', 'sanctum/csrf-cookie'],
'allowed_methods' => ['*'],
'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:5173')],
'allowed_headers' => ['*'],
'supports_credentials' => true,
```

### 3.5 Run migrations + seeders + serve

```bash
php artisan migrate --seed
php artisan serve            # http://localhost:8000
```

### 3.6 Point the frontend at the backend

Create `TG-Sales-Ai/.env`:

```dotenv
VITE_API_URL=http://localhost:8000/api
```

Then:

```bash
cd "../TG-Sales-Ai" && npm install && npm run dev
```

That's it — the SPA now talks to Laravel.

---

## 4. Authentication (Sanctum)

The frontend has a `portalLogin` call and expects protected routes. Use **Sanctum bearer tokens**.

Add these routes (not currently in the service files but needed):

| Method | Endpoint            | Body                       | Returns              |
|--------|---------------------|----------------------------|----------------------|
| POST   | `/api/auth/login`   | `{ email, password }`      | `{ data:{ user, token } }` |
| POST   | `/api/auth/logout`  | —                          | `{ message }`        |
| GET    | `/api/auth/me`      | (bearer)                   | `{ data: user }`     |
| POST   | `/api/portal/login` | `{ email, password }`      | `{ data:{ client, token } }` |

Attach the token in axios. Add to `src/services/api.js`:

```js
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('tg_token');
  if (token) config.headers.Authorization = `Bearer ${token}`;
  return config;
});
```

Protect API routes with `->middleware('auth:sanctum')`. Client-portal routes use a separate
guard/token ability (`portal`) so clients only see their own projects.

---

## 5. Database Schema

All tables use `id` (bigint, auto-increment PK), `created_at`, `updated_at`. FKs are
`*_id`. Money = `decimal(15,2)`. Enums are noted per column. Create these via Laravel
migrations (`php artisan make:migration`); phpMyAdmin is used to inspect/administer them.

### 5.1 Core / Auth

**users** — internal staff / app logins
| column | type | notes |
|---|---|---|
| name | string | |
| email | string unique | |
| password | string | hashed |
| role | enum | `admin,manager,sales,hr,accountant,pm,employee` |
| employee_id | FK→employees nullable | links login to HR record |

### 5.2 Sales module  (`salesService.js` → `/sales-*`, `/crm`, `/commission`, `/inquiry`, `/project`, `/costing`)

**sales_teams**: `name`, `region`, `manager_id`(FK→sales_persons), `target`(decimal).

**sales_persons**: `name`, `email`, `phone`, `team_id`(FK), `role`, `quota`(decimal), `status`.

**sales_quotes** (Deals): `title`, `client_name`, `client_id`(FK→clients nullable),
`person_id`(FK), `stage`(enum: `Discovery,Qualified,Proposal,Negotiation,Closed Won,Closed Lost`),
`value`(decimal), `probability`(int 0–100), `expected_close`(date), `notes`(text).

**sales_activities**: `person_id`(FK), `quote_id`(FK nullable), `type`(enum: `call,email,meeting,demo,follow_up`),
`subject`, `notes`(text), `activity_date`(datetime), `outcome`.

**crm_records**: `company`, `contact_name`, `email`, `phone`, `source`, `status`, `owner_id`(FK→sales_persons), `notes`.

**commissions**: `person_id`(FK), `quote_id`(FK), `amount`(decimal), `rate`(decimal), `status`(enum: `pending,approved,paid`), `period`(string YYYY-MM).

**inquiries**: `name`, `email`, `phone`, `company`, `message`(text), `status`(enum: `new,contacted,qualified,closed`), `assigned_to`(FK nullable).

**costings**: `quote_id`(FK), `line_item`, `category`, `unit_cost`(decimal), `qty`(int), `total`(decimal computed).

### 5.3 HR module  (`hrService.js` → `/hr/*`)

**departments**: `name`, `code`, `head_id`(FK→employees nullable), `description`.

**designations**: `title`, `department_id`(FK), `level`, `min_salary`(decimal), `max_salary`(decimal), `job_description`(text).

**employees**: `first_name`, `last_name`, `email` unique, `phone`, `department_id`(FK),
`designation_id`(FK), `manager_id`(FK→employees nullable, for organigram), `hire_date`(date),
`status`(enum: `active,on_leave,terminated`), `employment_type`(enum: `full_time,part_time,contract`),
`base_salary`(decimal), `skills`(json — array of `{name, level}`).

**salaries**: `employee_id`(FK), `amount`(decimal), `effective_date`(date), `type`(enum: `base,raise,bonus`), `reason`.

**timesheets**: `employee_id`(FK), `project_id`(FK nullable), `date`(date), `hours`(decimal),
`task`, `status`(enum: `pending,approved,rejected`), `reject_reason`(nullable), `approved_by`(FK nullable).

**leaves**: `employee_id`(FK), `type`(enum: `annual,sick,unpaid,maternity,other`), `start_date`,
`end_date`, `days`(decimal), `reason`, `status`(enum: `pending,approved,rejected`), `approved_by`(FK nullable).

**vacancies**: `title`, `department_id`(FK), `designation_id`(FK), `headcount`(int), `status`(enum: `open,on_hold,closed`), `description`(text), `posted_date`.

**applicants**: `vacancy_id`(FK), `name`, `email`, `phone`, `resume_path`, `stage`(enum: `applied,screening,interview,offer,hired,rejected`), `notes`.

**performance_reviews**: `employee_id`(FK), `reviewer_id`(FK→employees), `period`(string),
`rating`(int 1–5), `strengths`(text), `improvements`(text), `goals`(text), `status`.

> **Organigram** (`GET /hr/organigram`) is computed from `employees.manager_id` (nested tree).
> **Skills gap** endpoints compare `employees.skills` against `designations` required skills.

### 5.4 Projects module  (`projectService.js` → `/projects/*`, `/portal/*`)

**clients**: `name`, `company`, `email` unique, `phone`, `address`, `portal_password`(hashed, nullable), `status`.

**estimates**: `client_id`(FK), `title`, `status`(enum: `draft,sent,approved,rejected`), `total`(decimal),
`valid_until`(date), `line_items`(json), `notes`, `sent_at`(nullable).

**projects**: `name`, `client_id`(FK), `estimate_id`(FK nullable), `status`(enum: `planning,active,on_hold,completed,cancelled`),
`start_date`, `end_date`, `budget`(decimal), `progress`(int 0–100), `manager_id`(FK→employees), `clickup_list_id`(nullable), `description`(text).

**tasks** (WBS): `project_id`(FK), `parent_id`(FK→tasks nullable), `name`, `assignee_id`(FK→employees nullable),
`status`(enum: `todo,in_progress,review,done`), `priority`(enum: `low,medium,high,urgent`),
`start_date`, `due_date`, `progress`(int), `order`(int), `estimated_hours`(decimal).

**deliverables**: `project_id`(FK), `name`, `description`, `due_date`, `status`(enum: `pending,submitted,approved`), `approved_by`(FK nullable).

**project_invoices**: `project_id`(FK), `number`(string unique), `amount`(decimal), `tax`(decimal),
`total`(decimal), `status`(enum: `draft,sent,partial,paid,overdue`), `issue_date`, `due_date`, `paid_amount`(decimal default 0).

**invoice_payments**: `invoice_id`(FK→project_invoices), `amount`(decimal), `method`, `paid_at`(datetime), `reference`.

**project_documents**: `project_id`(FK), `name`, `file_path`, `mime`, `size`(int), `uploaded_by`(FK nullable).

**project_meetings** (minutes): `project_id`(FK), `title`, `meeting_date`(datetime), `attendees`(json), `agenda`(text), `minutes`(text), `action_items`(json).

### 5.5 Accounts / Finance module  (`accountsService.js` → `/accounts/*`)

**chart_of_accounts**: `code`(string unique), `name`, `type`(enum: `asset,liability,equity,income,expense`), `parent_id`(FK nullable), `is_active`(bool).

**vendors**: `name`, `email`, `phone`, `address`, `tax_id`, `payment_terms`, `status`.

**bills** (AP): `vendor_id`(FK), `number`(string), `amount`(decimal), `tax`(decimal), `total`(decimal),
`status`(enum: `draft,unpaid,partial,paid,overdue`), `issue_date`, `due_date`, `paid_amount`(decimal default 0), `line_items`(json).

**bill_payments**: `bill_id`(FK), `amount`(decimal), `method`, `paid_at`, `reference`.

**expenses**: `employee_id`(FK), `category`, `amount`(decimal), `description`, `expense_date`(date),
`status`(enum: `pending,approved,rejected`), `receipt_path`(nullable), `cost_center_id`(FK nullable), `project_id`(FK nullable), `approved_by`(FK nullable).

**fixed_costs**: `name`, `category`, `amount`(decimal), `frequency`(enum: `monthly,quarterly,yearly`), `cost_center_id`(FK nullable), `active`(bool).

**cost_centers**: `name`, `code`, `department_id`(FK nullable), `budget`(decimal).

**budgets**: `cost_center_id`(FK nullable), `account_id`(FK→chart_of_accounts nullable), `period`(string YYYY-MM),
`amount`(decimal), `notes`.

> **Derived / report endpoints** (no dedicated table — computed via queries):
> `ar-aging`, `ap-aging`, `budget-vs-actual`, `pnl/company`, `pnl/project/{id}`,
> `pnl/employee/{id}`, `pnl/monthly`, `costs/employee/{id}`, `costs/overhead`, `costs/project/{id}`.
> Invoices list (`/accounts/invoices`) aggregates `project_invoices`.

---

## 6. Full API Endpoint Reference

Every route below maps 1:1 to a function in the frontend service files. Group them in
`routes/api.php` under `->middleware('auth:sanctum')` (except `/portal/login`, `/auth/login`,
and public `/inquiry` POST).

Return shape is always `{ "data": ... }`. `params` (query string) support `page`, `per_page`,
`search`, and module-specific filters.

### 6.1 Sales  → `SalesController`, `CrmController`, etc.
| Verb | Route | Service fn |
|---|---|---|
| GET/POST | `/sales-team` | getTeams / createTeam |
| GET/POST | `/sales-person` | getPersons / createPerson |
| GET/POST | `/sales-quote` | getQuotes / createQuote |
| GET/POST | `/sales-activity` | getActivities / createActivity |
| GET/POST | `/crm` | getCRMRecords / createCRMRecord |
| GET/POST | `/commission` | getCommissions / createCommission |
| GET/POST | `/inquiry` | getInquiries / createInquiry |
| GET/POST | `/project` | getProjects / createProject (sales-side) |
| GET/POST | `/costing` | getCosting / createCosting |

> Use `Route::apiResource` where full CRUD is needed later; the frontend currently only calls
> GET (list) + POST (create) for these.

### 6.2 HR  → `Hr\*Controller`
| Verb | Route | Service fn |
|---|---|---|
| GET/POST | `/hr/employees` | getEmployees / createEmployee |
| GET/PUT/DELETE | `/hr/employees/{id}` | getEmployee / updateEmployee / deleteEmployee |
| PUT | `/hr/employees/{id}/skills` | updateEmployeeSkills |
| GET | `/hr/employees/{id}/salaries` | getSalaryHistory |
| GET/POST/PUT/DELETE | `/hr/departments[/{id}]` | departments CRUD |
| GET/POST/PUT | `/hr/designations[/{id}]` | designations CRUD |
| GET | `/hr/organigram` | getOrganigram |
| GET/POST | `/hr/timesheets` | getTimesheets / createTimesheet |
| GET | `/hr/timesheets/my` | getMyTimesheets |
| PUT | `/hr/timesheets/{id}` | updateTimesheet |
| PUT | `/hr/timesheets/{id}/approve` | approveTimesheet |
| PUT | `/hr/timesheets/{id}/reject` | rejectTimesheet (body: `{reason}`) |
| GET/POST | `/hr/leaves` | getLeaves / requestLeave |
| GET | `/hr/leaves/my` | getMyLeaves |
| PUT | `/hr/leaves/{id}/approve` \| `/reject` | approve/reject |
| POST | `/hr/salaries` | createSalary |
| GET/POST | `/hr/recruitment/vacancies` | getVacancies / createVacancy |
| PUT | `/hr/recruitment/vacancies/{id}` | updateVacancy |
| GET | `/hr/recruitment/vacancies/{id}/applicants` | getApplicants |
| POST | `/hr/recruitment/applicants` | createApplicant |
| PUT | `/hr/recruitment/applicants/{id}/stage` | updateApplicantStage (body: `{stage}`) |
| GET/POST/PUT | `/hr/performance/reviews[/{id}]` | reviews CRUD |
| GET | `/hr/skills-gap/{employeeId}` | getSkillsGap |
| GET | `/hr/skills-gap/dept/{deptId}` | getDeptSkillsGap |

### 6.3 Projects  → `Projects\*Controller`
| Verb | Route | Service fn |
|---|---|---|
| GET/POST | `/projects/estimates` | getEstimates / createEstimate |
| GET/PUT | `/projects/estimates/{id}` | getEstimate / updateEstimate |
| PUT | `/projects/estimates/{id}/approve\|reject\|send` | approve/reject/sendEstimate |
| GET/POST | `/projects` | getProjects / createProject |
| GET/PUT/DELETE | `/projects/{id}` | getProject / updateProject / deleteProject |
| GET | `/projects/{id}/stats` | getProjectStats |
| GET/POST | `/projects/{id}/tasks` | getTasks / createTask |
| GET/PUT/DELETE | `/projects/{id}/tasks/{taskId}` | task detail CRUD |
| PUT | `/projects/{id}/tasks/reorder` | reorderTasks (body: `{order:[ids]}`) |
| GET/POST | `/projects/{id}/deliverables` | deliverables |
| PUT | `/projects/{id}/deliverables/{did}[/approve]` | update/approve |
| GET/POST | `/projects/{id}/invoices` | invoices |
| PUT | `/projects/{id}/invoices/{iid}` | updateInvoice |
| POST | `/projects/{id}/invoices/{iid}/payment` | recordPayment |
| GET | `/projects/{id}/invoices/{iid}/pdf` | downloadInvoice (returns PDF blob) |
| GET/POST/DELETE | `/projects/{id}/documents[/{docId}]` | docs (multipart upload) |
| GET/POST/PUT | `/projects/{id}/meetings[/{mid}]` | meeting minutes |
| POST | `/projects/{id}/sync-clickup` | syncClickUp |
| PUT | `/projects/{id}/clickup` | setClickUpList (body: `{list_id}`) |
| GET/POST/PUT | `/projects/clients[/{id}]` | clients CRUD |

**Client Portal** (portal token guard):
| GET | `/portal/projects` | getPortalProjects |
| GET | `/portal/projects/{id}` | getPortalProject |
| POST | `/portal/login` | portalLogin |

### 6.4 Accounts  → `Accounts\*Controller`
| Verb | Route | Service fn |
|---|---|---|
| GET/POST/PUT/DELETE | `/accounts/chart[/{id}]` | chart of accounts CRUD |
| GET/POST/PUT/DELETE | `/accounts/vendors[/{id}]` | vendors CRUD |
| GET/POST | `/accounts/bills` | getBills / createBill |
| GET/PUT | `/accounts/bills/{id}` | getBill / updateBill |
| POST | `/accounts/bills/{id}/pay` | payBill |
| GET | `/accounts/invoices` | getAllInvoices |
| GET | `/accounts/ar-aging` \| `/ap-aging` | aging reports |
| GET/POST/PUT | `/accounts/expenses[/{id}]` | expenses CRUD |
| GET | `/accounts/expenses/my` | getMyExpenses |
| PUT | `/accounts/expenses/{id}/approve\|reject` | approve/reject |
| POST | `/accounts/expenses/{id}/receipt` | uploadReceipt (multipart) |
| GET/POST/PUT/DELETE | `/accounts/fixed-costs[/{id}]` | fixed costs CRUD |
| GET/POST/PUT | `/accounts/cost-centers[/{id}]` | cost centers CRUD |
| GET/POST/PUT | `/accounts/budgets[/{id}]` | budgets CRUD |
| GET | `/accounts/budget-vs-actual` | getBudgetVsActual |
| GET | `/accounts/pnl/company` | getCompanyPnL |
| GET | `/accounts/pnl/project/{id}` | getProjectPnL |
| GET | `/accounts/pnl/employee/{id}` | getEmployeePnL |
| GET | `/accounts/pnl/monthly` | getMonthlyPnL |
| GET | `/accounts/costs/employee/{id}` | getEmployeeHourlyCost (?month=) |
| GET | `/accounts/costs/overhead` | getOrgOverheadHourly (?month=) |
| GET | `/accounts/costs/project/{id}` | getProjectTrueCost |

### 6.5 AI  → `AiController` (proxies Claude API)
| Verb | Route | Body | Purpose |
|---|---|---|---|
| POST | `/ai/sales-research` | `{company_name}` | company intel |
| POST | `/ai/meeting-summary` | `{raw_notes}` | agenda/decisions/actions |
| POST | `/ai/followup-email` | `{deal_context}` | email draft |
| POST | `/ai/deal-insights` | `{deal_id}` | next-best-action |
| POST | `/ai/generate-jd` | `{...}` | job description |
| POST | `/ai/generate-sop` | `{...}` | SOP generation |
| POST | `/ai/project-risk` | `{project_id}` | risk analysis |
| POST | `/ai/budget-anomaly` | `{...}` | anomaly detection |

**AI controller pattern** (server-side, keeps key secret):

```php
// app/Http/Controllers/AiController.php
public function salesResearch(Request $r) {
    $r->validate(['company_name' => 'required|string']);
    $resp = Http::withHeaders([
        'x-api-key' => config('services.anthropic.key'),
        'anthropic-version' => '2023-06-01',
    ])->post('https://api.anthropic.com/v1/messages', [
        'model' => config('services.anthropic.model', 'claude-sonnet-5'),
        'max_tokens' => 1024,
        'messages' => [[
            'role' => 'user',
            'content' => "Research the company \"{$r->company_name}\" for a B2B sales call. "
                . "Return JSON with keys: overview, industry, size, pain_points, talking_points.",
        ]],
    ])->json();
    return response()->json(['data' => $resp['content'][0]['text'] ?? '']);
}
```

Add to `config/services.php`:

```php
'anthropic' => [
    'key' => env('ANTHROPIC_API_KEY'),
    'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5'),
],
```

---

## 7. File Uploads

Endpoints that accept `multipart/form-data`:
- `POST /projects/{id}/documents`
- `POST /accounts/expenses/{id}/receipt`
- (recruitment) applicant resumes

```bash
php artisan storage:link
```

Store with `$request->file('file')->store('documents', 'public')`, save the returned path,
and return a public URL (`Storage::url($path)`).

---

## 8. Suggested Controller/Model Layout

```
app/Http/Controllers/
├── AuthController.php
├── AiController.php
├── Sales/{Team,Person,Quote,Activity,Crm,Commission,Inquiry,Costing}Controller.php
├── Hr/{Employee,Department,Designation,Timesheet,Leave,Salary,Vacancy,Applicant,Review,SkillsGap,Organigram}Controller.php
├── Projects/{Estimate,Project,Task,Deliverable,Invoice,Document,Meeting,Client,Portal,ClickUp}Controller.php
└── Accounts/{ChartOfAccount,Vendor,Bill,Expense,FixedCost,CostCenter,Budget,Report,Pnl,Cost}Controller.php
```

Generate a model + migration + resource controller in one command per entity, e.g.:

```bash
php artisan make:model Employee -mcr
php artisan make:model Project  -mcr
# ...repeat per table in §5
```

Use **API Resources** (`php artisan make:resource EmployeeResource`) to shape JSON and wrap in
`data` automatically (Laravel resources already nest under `data`).

---

## 9. Seeders (so the UI has data on first load)

Create `database/seeders/DatabaseSeeder.php` calling factories for:
demo `users` (admin@tg.local / password), `departments`, `designations`, 15 `employees`,
`sales_teams` + `sales_persons`, 10 `sales_quotes` across stages, `clients`, 5 `projects`
with `tasks`, `estimates`, `project_invoices`, `chart_of_accounts` (standard COA),
`vendors`, `bills`, `expenses`, `budgets`.

```bash
php artisan make:factory EmployeeFactory --model=Employee
php artisan migrate:fresh --seed
```

Verify the seeded rows in **phpMyAdmin** (`tg_sales_ai` → browse tables).

---

## 10. Making the Whole Website Dynamic — Frontend Wiring Plan

The service layer is done. Pages fall into two states:

1. **Already wired**: `sales`, `projects` import their service. Confirm each `useEffect` calls the
   service and remove any leftover hardcoded arrays (`FUNNEL_DATA`, `KANBAN_STAGES` can stay as
   static config; deal lists must come from `getQuotes`).
2. **Not yet wired**: `hr`, `accounts`, `strategy`, `marketing`, `operations`, `dashboard`,
   `aftersales`, `support`, `documents`, `meetings`, `training`, `setup`, `settings`, `portal`
   currently render local/hardcoded arrays. For each, replace the local array with a
   `useApi(<service>.<getter>)` + `useEffect(execute, [])` and map over `data`.

Pattern to apply per page:

```jsx
import useApi from '../../../hooks/useApi';
import hrService from '../../../services/hrService';

const { data: employees, loading, execute } = useApi(hrService.getEmployees);
useEffect(() => { execute(); }, []);           // fires on mount
// render: loading ? <Spinner/> : employees.map(...)
```

Create-forms already call `create*` (see `sales/index.jsx` `createQuote`). Follow that pattern:
on submit → `await service.createX(payload)` → re-`execute()` to refresh → `toast.success`.

> **Order of work** (after backend is up): dashboard (aggregate stats endpoint), then the four
> big modules (HR, Accounts, Projects, Sales), then the lighter pages. Strategy/Marketing/
> Operations/Training/Support/Documents/Meetings need their own tables + service methods added
> (not yet in the service files) — flag these as a phase 2 once the four core modules are live.

### Endpoints the frontend references but that need new tables/services (phase 2)
`strategy`, `marketing`, `operations`, `aftersales`, `support`, `documents` (global, not
project-scoped), `meetings` (global calendar), `training`, `settings` all render UI but have
**no service file yet**. Add `strategyService.js`, `marketingService.js`, etc., mirroring the
existing pattern, plus matching Laravel controllers/tables, when you reach that phase.

---

## 11. Build Order Checklist

- [ ] 1. Laravel project + Sanctum + `.env` + DB `tg_sales_ai` in phpMyAdmin
- [ ] 2. `auth` (login/me/logout) + axios interceptor
- [ ] 3. Migrations for §5 (core, sales, hr, projects, accounts)
- [ ] 4. Models + API-resource controllers + `routes/api.php` (§6)
- [ ] 5. Seeders + `migrate:fresh --seed`, verify in phpMyAdmin
- [ ] 6. AI controller wired to Claude API
- [ ] 7. File uploads (`storage:link`)
- [ ] 8. Point `VITE_API_URL`, wire remaining pages (§10)
- [ ] 9. Phase 2: strategy/marketing/operations/etc. tables + services
- [ ] 10. Deploy (see §12)

---

## 12. Deployment Notes

- Serve Laravel behind Nginx/Apache with `public/` as web root; run `php artisan config:cache`.
- Build frontend: `npm run build` → deploy `dist/`. Set `VITE_API_URL` to the production API URL
  at build time.
- Run migrations on the server (`php artisan migrate --force`). Manage the production DB via a
  hosted phpMyAdmin or `php artisan tinker`.
- Set `APP_ENV=production`, `APP_DEBUG=false`, strong `APP_KEY` (`php artisan key:generate`).
- Keep `ANTHROPIC_API_KEY` only in server `.env` — never in the frontend bundle.

---

*Generated from the frontend API contract in `TG-Sales-Ai/src/services/*.js`. Keep this file in
sync when service methods are added.*
