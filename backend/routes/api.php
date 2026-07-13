<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\Sales\SalesController;
use App\Http\Controllers\Hr\HrController;
use App\Http\Controllers\Projects\ProjectController;
use App\Http\Controllers\Projects\PortalController;
use App\Http\Controllers\Accounts\AccountsController;
use App\Http\Controllers\Strategy\StrategyController;
use App\Http\Controllers\Modules\ModulesController;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/portal/login', [PortalController::class, 'login']);
Route::post('/inquiry', [SalesController::class, 'storeInquiry']); // public lead capture

/*
|--------------------------------------------------------------------------
| Authenticated API
|--------------------------------------------------------------------------
| NOTE: auth:sanctum is commented out for local bring-up so the seeded
| frontend works immediately. Uncomment the group middleware to lock down.
*/
Route::middleware('auth:sanctum')->group(function () {

    // These two resolve the current user from the bearer token, so they must
    // run through the Sanctum guard even while the rest of the API is open.
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
    });

    /* ───────────── STRATEGY (authorization required) ───────────── */
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/strategy/goals',        [StrategyController::class, 'goals']);
        Route::post('/strategy/goals',       [StrategyController::class, 'storeGoal']);
        Route::put('/strategy/goals/{id}',   [StrategyController::class, 'updateGoal']);
        Route::delete('/strategy/goals/{id}',[StrategyController::class, 'destroyGoal']);

        Route::get('/strategy/items',        [StrategyController::class, 'items']);
        Route::post('/strategy/items',       [StrategyController::class, 'storeItem']);
        Route::put('/strategy/items/{id}',   [StrategyController::class, 'updateItem']);
        Route::delete('/strategy/items/{id}',[StrategyController::class, 'destroyItem']);
    });

    /* ───────────── SALES ───────────── */
    Route::get('/sales-team',  [SalesController::class, 'teams']);
    Route::post('/sales-team', [SalesController::class, 'storeTeam']);
    Route::get('/sales-person',  [SalesController::class, 'persons']);
    Route::post('/sales-person', [SalesController::class, 'storePerson']);
    Route::get('/sales-quote',  [SalesController::class, 'quotes']);
    Route::post('/sales-quote', [SalesController::class, 'storeQuote']);
    Route::get('/sales-activity',  [SalesController::class, 'activities']);
    Route::post('/sales-activity', [SalesController::class, 'storeActivity']);
    Route::get('/crm',  [SalesController::class, 'crm']);
    Route::post('/crm', [SalesController::class, 'storeCrm']);
    Route::get('/commission',  [SalesController::class, 'commissions']);
    Route::post('/commission', [SalesController::class, 'storeCommission']);
    Route::get('/inquiry', [SalesController::class, 'inquiries']);
    Route::get('/project',  [SalesController::class, 'projects']);
    Route::post('/project', [SalesController::class, 'storeProject']);
    Route::get('/costing',  [SalesController::class, 'costing']);
    Route::post('/costing', [SalesController::class, 'storeCosting']);

    /* ───────────── HR ───────────── */
    Route::get('/hr/employees',  [HrController::class, 'employees']);
    Route::post('/hr/employees', [HrController::class, 'storeEmployee']);
    Route::get('/hr/employees/{id}',    [HrController::class, 'employee']);
    Route::put('/hr/employees/{id}',    [HrController::class, 'updateEmployee']);
    Route::delete('/hr/employees/{id}', [HrController::class, 'destroyEmployee']);
    Route::put('/hr/employees/{id}/skills', [HrController::class, 'updateSkills']);
    Route::get('/hr/employees/{id}/salaries', [HrController::class, 'salaryHistory']);

    Route::get('/hr/departments',  [HrController::class, 'departments']);
    Route::post('/hr/departments', [HrController::class, 'storeDepartment']);
    Route::put('/hr/departments/{id}',    [HrController::class, 'updateDepartment']);
    Route::delete('/hr/departments/{id}', [HrController::class, 'destroyDepartment']);

    Route::get('/hr/designations',  [HrController::class, 'designations']);
    Route::post('/hr/designations', [HrController::class, 'storeDesignation']);
    Route::put('/hr/designations/{id}', [HrController::class, 'updateDesignation']);

    Route::get('/hr/organigram', [HrController::class, 'organigram']);

    Route::get('/hr/timesheets/my', [HrController::class, 'myTimesheets']);
    Route::get('/hr/timesheets',    [HrController::class, 'timesheets']);
    Route::post('/hr/timesheets',   [HrController::class, 'storeTimesheet']);
    Route::put('/hr/timesheets/{id}', [HrController::class, 'updateTimesheet']);
    Route::put('/hr/timesheets/{id}/approve', [HrController::class, 'approveTimesheet']);
    Route::put('/hr/timesheets/{id}/reject',  [HrController::class, 'rejectTimesheet']);

    Route::get('/hr/leaves/my', [HrController::class, 'myLeaves']);
    Route::get('/hr/leaves',    [HrController::class, 'leaves']);
    Route::post('/hr/leaves',   [HrController::class, 'requestLeave']);
    Route::put('/hr/leaves/{id}/approve', [HrController::class, 'approveLeave']);
    Route::put('/hr/leaves/{id}/reject',  [HrController::class, 'rejectLeave']);

    Route::post('/hr/salaries', [HrController::class, 'storeSalary']);

    Route::get('/hr/recruitment/vacancies',  [HrController::class, 'vacancies']);
    Route::post('/hr/recruitment/vacancies', [HrController::class, 'storeVacancy']);
    Route::put('/hr/recruitment/vacancies/{id}', [HrController::class, 'updateVacancy']);
    Route::get('/hr/recruitment/vacancies/{id}/applicants', [HrController::class, 'applicants']);
    Route::post('/hr/recruitment/applicants', [HrController::class, 'storeApplicant']);
    Route::put('/hr/recruitment/applicants/{id}/stage', [HrController::class, 'updateApplicantStage']);

    Route::get('/hr/performance/reviews',  [HrController::class, 'reviews']);
    Route::post('/hr/performance/reviews', [HrController::class, 'storeReview']);
    Route::put('/hr/performance/reviews/{id}', [HrController::class, 'updateReview']);

    Route::get('/hr/skills-gap/dept/{deptId}', [HrController::class, 'deptSkillsGap']);
    Route::get('/hr/skills-gap/{employeeId}',  [HrController::class, 'skillsGap']);

    /* ───────────── PROJECTS ───────────── */
    Route::get('/projects/estimates',  [ProjectController::class, 'estimates']);
    Route::post('/projects/estimates', [ProjectController::class, 'storeEstimate']);
    Route::get('/projects/estimates/{id}', [ProjectController::class, 'estimate']);
    Route::put('/projects/estimates/{id}', [ProjectController::class, 'updateEstimate']);
    Route::put('/projects/estimates/{id}/approve', [ProjectController::class, 'approveEstimate']);
    Route::put('/projects/estimates/{id}/reject',  [ProjectController::class, 'rejectEstimate']);
    Route::put('/projects/estimates/{id}/send',    [ProjectController::class, 'sendEstimate']);

    Route::get('/projects/clients',  [ProjectController::class, 'clients']);
    Route::post('/projects/clients', [ProjectController::class, 'storeClient']);
    Route::get('/projects/clients/{id}', [ProjectController::class, 'client']);
    Route::put('/projects/clients/{id}', [ProjectController::class, 'updateClient']);

    Route::get('/projects',  [ProjectController::class, 'index']);
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::get('/projects/{id}',    [ProjectController::class, 'show']);
    Route::put('/projects/{id}',    [ProjectController::class, 'update']);
    Route::delete('/projects/{id}', [ProjectController::class, 'destroy']);
    Route::get('/projects/{id}/stats', [ProjectController::class, 'stats']);

    Route::put('/projects/{id}/tasks/reorder', [ProjectController::class, 'reorderTasks']);
    Route::get('/projects/{id}/tasks',  [ProjectController::class, 'tasks']);
    Route::post('/projects/{id}/tasks', [ProjectController::class, 'storeTask']);
    Route::get('/projects/{id}/tasks/{taskId}',    [ProjectController::class, 'task']);
    Route::put('/projects/{id}/tasks/{taskId}',    [ProjectController::class, 'updateTask']);
    Route::delete('/projects/{id}/tasks/{taskId}', [ProjectController::class, 'destroyTask']);

    Route::get('/projects/{id}/deliverables',  [ProjectController::class, 'deliverables']);
    Route::post('/projects/{id}/deliverables', [ProjectController::class, 'storeDeliverable']);
    Route::put('/projects/{id}/deliverables/{did}', [ProjectController::class, 'updateDeliverable']);
    Route::put('/projects/{id}/deliverables/{did}/approve', [ProjectController::class, 'approveDeliverable']);

    Route::get('/projects/{id}/invoices',  [ProjectController::class, 'invoices']);
    Route::post('/projects/{id}/invoices', [ProjectController::class, 'storeInvoice']);
    Route::put('/projects/{id}/invoices/{iid}', [ProjectController::class, 'updateInvoice']);
    Route::post('/projects/{id}/invoices/{iid}/payment', [ProjectController::class, 'recordPayment']);
    Route::get('/projects/{id}/invoices/{iid}/pdf', [ProjectController::class, 'downloadInvoice']);

    Route::get('/projects/{id}/documents',  [ProjectController::class, 'documents']);
    Route::post('/projects/{id}/documents', [ProjectController::class, 'uploadDocument']);
    Route::delete('/projects/{id}/documents/{docId}', [ProjectController::class, 'destroyDocument']);

    Route::get('/projects/{id}/meetings',  [ProjectController::class, 'meetings']);
    Route::post('/projects/{id}/meetings', [ProjectController::class, 'storeMeeting']);
    Route::put('/projects/{id}/meetings/{mid}', [ProjectController::class, 'updateMeeting']);

    Route::post('/projects/{id}/sync-clickup', [ProjectController::class, 'syncClickUp']);
    Route::put('/projects/{id}/clickup', [ProjectController::class, 'setClickUpList']);

    /* ───── Client Portal (read) ───── */
    Route::get('/portal/projects',      [PortalController::class, 'projects']);
    Route::get('/portal/projects/{id}', [PortalController::class, 'project']);

    /* ───────────── ACCOUNTS ───────────── */
    Route::get('/accounts/chart',  [AccountsController::class, 'accounts']);
    Route::post('/accounts/chart', [AccountsController::class, 'storeAccount']);
    Route::put('/accounts/chart/{id}',    [AccountsController::class, 'updateAccount']);
    Route::delete('/accounts/chart/{id}', [AccountsController::class, 'destroyAccount']);

    Route::get('/accounts/vendors',  [AccountsController::class, 'vendors']);
    Route::post('/accounts/vendors', [AccountsController::class, 'storeVendor']);
    Route::put('/accounts/vendors/{id}',    [AccountsController::class, 'updateVendor']);
    Route::delete('/accounts/vendors/{id}', [AccountsController::class, 'destroyVendor']);

    Route::get('/accounts/bills',  [AccountsController::class, 'bills']);
    Route::post('/accounts/bills', [AccountsController::class, 'storeBill']);
    Route::get('/accounts/bills/{id}', [AccountsController::class, 'bill']);
    Route::put('/accounts/bills/{id}', [AccountsController::class, 'updateBill']);
    Route::post('/accounts/bills/{id}/pay', [AccountsController::class, 'payBill']);

    Route::get('/accounts/invoices',  [AccountsController::class, 'invoices']);
    Route::post('/accounts/invoices', [AccountsController::class, 'storeInvoice']);
    Route::get('/accounts/ar-aging',  [AccountsController::class, 'arAging']);
    Route::get('/accounts/ap-aging',  [AccountsController::class, 'apAging']);

    Route::get('/accounts/expenses/my', [AccountsController::class, 'myExpenses']);
    Route::get('/accounts/expenses',    [AccountsController::class, 'expenses']);
    Route::post('/accounts/expenses',   [AccountsController::class, 'storeExpense']);
    Route::put('/accounts/expenses/{id}', [AccountsController::class, 'updateExpense']);
    Route::put('/accounts/expenses/{id}/approve', [AccountsController::class, 'approveExpense']);
    Route::put('/accounts/expenses/{id}/reject',  [AccountsController::class, 'rejectExpense']);
    Route::post('/accounts/expenses/{id}/receipt', [AccountsController::class, 'uploadReceipt']);

    Route::get('/accounts/fixed-costs',  [AccountsController::class, 'fixedCosts']);
    Route::post('/accounts/fixed-costs', [AccountsController::class, 'storeFixedCost']);
    Route::put('/accounts/fixed-costs/{id}',    [AccountsController::class, 'updateFixedCost']);
    Route::delete('/accounts/fixed-costs/{id}', [AccountsController::class, 'destroyFixedCost']);

    Route::get('/accounts/cost-centers',  [AccountsController::class, 'costCenters']);
    Route::post('/accounts/cost-centers', [AccountsController::class, 'storeCostCenter']);
    Route::put('/accounts/cost-centers/{id}', [AccountsController::class, 'updateCostCenter']);

    Route::get('/accounts/budget-vs-actual', [AccountsController::class, 'budgetVsActual']);
    Route::get('/accounts/budgets',  [AccountsController::class, 'budgets']);
    Route::post('/accounts/budgets', [AccountsController::class, 'storeBudget']);
    Route::put('/accounts/budgets/{id}', [AccountsController::class, 'updateBudget']);

    Route::get('/accounts/pnl/company', [AccountsController::class, 'companyPnL']);
    Route::get('/accounts/pnl/monthly', [AccountsController::class, 'monthlyPnL']);
    Route::get('/accounts/pnl/project/{id}',  [AccountsController::class, 'projectPnL']);
    Route::get('/accounts/pnl/employee/{id}', [AccountsController::class, 'employeePnL']);

    Route::get('/accounts/costs/overhead', [AccountsController::class, 'orgOverheadHourly']);
    Route::get('/accounts/costs/employee/{id}', [AccountsController::class, 'employeeHourlyCost']);
    Route::get('/accounts/costs/project/{id}',  [AccountsController::class, 'projectTrueCost']);

    /* ───────────── AI ───────────── */
    Route::post('/ai/sales-research',  [AiController::class, 'salesResearch']);
    Route::post('/ai/meeting-summary', [AiController::class, 'meetingSummary']);
    Route::post('/ai/followup-email',  [AiController::class, 'followupEmail']);
    Route::post('/ai/deal-insights',   [AiController::class, 'dealInsights']);
    Route::post('/ai/generate-jd',     [AiController::class, 'generateJD']);
    Route::post('/ai/generate-sop',    [AiController::class, 'generateSOP']);
    Route::post('/ai/project-risk',    [AiController::class, 'projectRisk']);
    Route::post('/ai/budget-anomaly',  [AiController::class, 'budgetAnomaly']);

    /* ───────────── MODULES (Marketing, After Sales, Support, Operations, Documents, Meetings, Training) ───────────── */
    Route::get('/marketing/campaigns',   [ModulesController::class, 'campaigns']);
    Route::post('/marketing/campaigns',  [ModulesController::class, 'storeCampaign']);

    Route::get('/aftersales/customers',  [ModulesController::class, 'customers']);
    Route::post('/aftersales/customers', [ModulesController::class, 'storeCustomer']);

    Route::get('/support/tickets',       [ModulesController::class, 'tickets']);
    Route::post('/support/tickets',      [ModulesController::class, 'storeTicket']);

    Route::get('/operations/inventory',  [ModulesController::class, 'inventory']);
    Route::post('/operations/inventory', [ModulesController::class, 'storeInventory']);

    Route::get('/documents',             [ModulesController::class, 'documents']);
    Route::post('/documents',            [ModulesController::class, 'storeDocument']);

    Route::get('/meetings',              [ModulesController::class, 'meetings']);
    Route::post('/meetings',             [ModulesController::class, 'storeMeeting']);

    Route::get('/training/courses',      [ModulesController::class, 'courses']);
    Route::post('/training/courses',     [ModulesController::class, 'storeCourse']);

});
