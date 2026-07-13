<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Estimate;
use App\Models\Project;
use App\Models\Task;
use App\Models\Deliverable;
use App\Models\ProjectInvoice;
use App\Models\InvoicePayment;
use App\Models\ProjectDocument;
use App\Models\ProjectMeeting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProjectController extends Controller
{
    private function ok($data, $code = 200) { return response()->json(['success' => true, 'data' => $data], $code); }

    // ── Estimates ──
    public function estimates(Request $r)      { $q = Estimate::query(); if ($r->filled('status')) $q->where('status', $r->status); return $this->ok($q->latest()->get()); }
    public function estimate($id)              { return $this->ok(Estimate::findOrFail($id)); }
    public function storeEstimate(Request $r)  { return $this->ok(Estimate::create($r->all()), 201); }
    public function updateEstimate(Request $r, $id){ $e = Estimate::findOrFail($id); $e->update($r->all()); return $this->ok($e); }
    public function approveEstimate($id)       { $e = Estimate::findOrFail($id); $e->update(['status' => 'approved']); return $this->ok($e); }
    public function rejectEstimate($id)        { $e = Estimate::findOrFail($id); $e->update(['status' => 'rejected']); return $this->ok($e); }
    public function sendEstimate($id)          { $e = Estimate::findOrFail($id); $e->update(['status' => 'sent', 'sent_at' => now()]); return $this->ok($e); }

    // ── Projects ──
    public function index(Request $r)          { $q = Project::query(); if ($r->filled('status')) $q->where('status', $r->status); return $this->ok($q->latest()->get()); }
    public function show($id)                  { return $this->ok(Project::findOrFail($id)); }
    public function store(Request $r)          { return $this->ok(Project::create($r->all()), 201); }
    public function update(Request $r, $id)    { $p = Project::findOrFail($id); $p->update($r->all()); return $this->ok($p); }
    public function destroy($id)               { Project::findOrFail($id)->delete(); return $this->ok(['deleted' => true]); }
    public function stats($id)
    {
        $p = Project::findOrFail($id);
        return $this->ok([
            'tasks_total'    => Task::where('project_id', $id)->count(),
            'tasks_done'     => Task::where('project_id', $id)->where('status', 'done')->count(),
            'deliverables'   => Deliverable::where('project_id', $id)->count(),
            'invoiced'       => ProjectInvoice::where('project_id', $id)->sum('total'),
            'paid'           => ProjectInvoice::where('project_id', $id)->sum('paid_amount'),
            'progress'       => $p->progress,
            'budget'         => $p->budget,
        ]);
    }

    // ── Tasks ──
    public function tasks(Request $r, $projectId){ $q = Task::where('project_id', $projectId); if ($r->filled('status')) $q->where('status', $r->status); return $this->ok($q->orderBy('order')->get()); }
    public function task($projectId, $taskId)  { return $this->ok(Task::where('project_id', $projectId)->findOrFail($taskId)); }
    public function storeTask(Request $r, $projectId){ return $this->ok(Task::create(array_merge($r->all(), ['project_id' => $projectId])), 201); }
    public function updateTask(Request $r, $projectId, $taskId){ $t = Task::where('project_id', $projectId)->findOrFail($taskId); $t->update($r->all()); return $this->ok($t); }
    public function destroyTask($projectId, $taskId){ Task::where('project_id', $projectId)->findOrFail($taskId)->delete(); return $this->ok(['deleted' => true]); }
    public function reorderTasks(Request $r, $projectId)
    {
        foreach ($r->input('order', []) as $i => $taskId) {
            Task::where('project_id', $projectId)->where('id', $taskId)->update(['order' => $i]);
        }
        return $this->ok(['reordered' => true]);
    }

    // ── Deliverables ──
    public function deliverables($projectId)   { return $this->ok(Deliverable::where('project_id', $projectId)->get()); }
    public function storeDeliverable(Request $r, $projectId){ return $this->ok(Deliverable::create(array_merge($r->all(), ['project_id' => $projectId])), 201); }
    public function updateDeliverable(Request $r, $projectId, $id){ $d = Deliverable::where('project_id', $projectId)->findOrFail($id); $d->update($r->all()); return $this->ok($d); }
    public function approveDeliverable($projectId, $id){ $d = Deliverable::where('project_id', $projectId)->findOrFail($id); $d->update(['status' => 'approved']); return $this->ok($d); }

    // ── Invoices ──
    public function invoices($projectId)       { return $this->ok(ProjectInvoice::where('project_id', $projectId)->get()); }
    public function storeInvoice(Request $r, $projectId){ return $this->ok(ProjectInvoice::create(array_merge($r->all(), ['project_id' => $projectId])), 201); }
    public function updateInvoice(Request $r, $projectId, $id){ $inv = ProjectInvoice::where('project_id', $projectId)->findOrFail($id); $inv->update($r->all()); return $this->ok($inv); }
    public function recordPayment(Request $r, $projectId, $id)
    {
        $inv = ProjectInvoice::where('project_id', $projectId)->findOrFail($id);
        $pay = InvoicePayment::create([
            'invoice_id' => $inv->id,
            'amount'     => $r->input('amount', 0),
            'method'     => $r->input('method'),
            'paid_at'    => now(),
            'reference'  => $r->input('reference'),
        ]);
        $inv->paid_amount += $pay->amount;
        $inv->status = $inv->paid_amount >= $inv->total ? 'paid' : 'partial';
        $inv->save();
        return $this->ok($inv);
    }
    public function downloadInvoice($projectId, $id)
    {
        $inv = ProjectInvoice::where('project_id', $projectId)->findOrFail($id);
        // Minimal placeholder PDF stream (frontend downloads a blob)
        $content = "%PDF-1.4\nInvoice {$inv->number} — Total {$inv->total}\n";
        return response($content, 200, ['Content-Type' => 'application/pdf']);
    }

    // ── Documents ──
    public function documents($projectId)      { return $this->ok(ProjectDocument::where('project_id', $projectId)->get()); }
    public function uploadDocument(Request $r, $projectId)
    {
        $file = $r->file('file');
        $path = $file ? $file->store('project_documents', 'public') : null;
        $doc = ProjectDocument::create([
            'project_id' => $projectId,
            'name'       => $file ? $file->getClientOriginalName() : $r->input('name', 'document'),
            'file_path'  => $path,
            'mime'       => $file?->getClientMimeType(),
            'size'       => $file?->getSize() ?? 0,
        ]);
        return $this->ok($doc, 201);
    }
    public function destroyDocument($projectId, $docId){ ProjectDocument::where('project_id', $projectId)->findOrFail($docId)->delete(); return $this->ok(['deleted' => true]); }

    // ── Meetings ──
    public function meetings($projectId)       { return $this->ok(ProjectMeeting::where('project_id', $projectId)->latest('meeting_date')->get()); }
    public function storeMeeting(Request $r, $projectId){ return $this->ok(ProjectMeeting::create(array_merge($r->all(), ['project_id' => $projectId])), 201); }
    public function updateMeeting(Request $r, $projectId, $id){ $m = ProjectMeeting::where('project_id', $projectId)->findOrFail($id); $m->update($r->all()); return $this->ok($m); }

    // ── ClickUp (stubs) ──
    public function syncClickUp($projectId)    { return $this->ok(['synced' => true, 'project_id' => $projectId]); }
    public function setClickUpList(Request $r, $projectId){ $p = Project::findOrFail($projectId); $p->update(['clickup_list_id' => $r->input('list_id')]); return $this->ok($p); }

    // ── Clients ──
    public function clients(Request $r)        { $q = Client::query(); if ($r->filled('search')) $q->where('name','like',"%{$r->search}%"); return $this->ok($q->latest()->get()); }
    public function client($id)                { return $this->ok(Client::findOrFail($id)); }
    public function storeClient(Request $r)    { return $this->ok(Client::create($r->all()), 201); }
    public function updateClient(Request $r, $id){ $c = Client::findOrFail($id); $c->update($r->all()); return $this->ok($c); }
}
