<?php

namespace App\Http\Controllers\Modules;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\AftersalesCustomer;
use App\Models\SupportTicket;
use App\Models\InventoryItem;
use App\Models\DocumentFile;
use App\Models\Meeting;
use App\Models\Course;
use Illuminate\Http\Request;

class ModulesController extends Controller
{
    private function ok($data, $code = 200)
    {
        return response()->json(['success' => true, 'data' => $data], $code);
    }

    private function stamp(array $data, Request $r): array
    {
        $data['user_id'] = optional($r->user())->id;
        return $data;
    }

    // ── Marketing: Campaigns ──
    public function campaigns()
    {
        return $this->ok(Campaign::latest()->get());
    }
    public function storeCampaign(Request $r)
    {
        $data = $r->validate([
            'name'       => ['required', 'string', 'max:255'],
            'channel'    => ['nullable', 'string', 'max:255'],
            'budget'     => ['nullable', 'numeric', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date'],
            'status'     => ['nullable', 'string', 'max:50'],
        ]);
        return $this->ok(Campaign::create($this->stamp($data, $r)), 201);
    }

    // ── After Sales: Customers ──
    public function customers()
    {
        return $this->ok(AftersalesCustomer::latest()->get());
    }
    public function storeCustomer(Request $r)
    {
        $data = $r->validate([
            'client_name'    => ['required', 'string', 'max:255'],
            'product'        => ['nullable', 'string', 'max:255'],
            'type'           => ['nullable', 'string', 'max:255'],
            'mrr'            => ['nullable', 'numeric', 'min:0'],
            'nps'            => ['nullable', 'integer', 'min:0', 'max:10'],
            'customer_since' => ['nullable', 'date'],
            'status'         => ['nullable', 'string', 'max:50'],
        ]);
        return $this->ok(AftersalesCustomer::create($this->stamp($data, $r)), 201);
    }

    // ── Support: Tickets ──
    public function tickets()
    {
        return $this->ok(SupportTicket::latest()->get());
    }
    public function storeTicket(Request $r)
    {
        $data = $r->validate([
            'subject'     => ['required', 'string', 'max:255'],
            'priority'    => ['nullable', 'string', 'max:50'],
            'client'      => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status'      => ['nullable', 'string', 'max:50'],
        ]);
        return $this->ok(SupportTicket::create($this->stamp($data, $r)), 201);
    }

    // ── Operations: Inventory ──
    public function inventory()
    {
        return $this->ok(InventoryItem::latest()->get());
    }
    public function storeInventory(Request $r)
    {
        $data = $r->validate([
            'name'       => ['required', 'string', 'max:255'],
            'sku'        => ['nullable', 'string', 'max:255'],
            'category'   => ['nullable', 'string', 'max:255'],
            'stock'      => ['nullable', 'integer'],
            'reorder_at' => ['nullable', 'integer'],
            'price'      => ['nullable', 'numeric', 'min:0'],
        ]);
        return $this->ok(InventoryItem::create($this->stamp($data, $r)), 201);
    }

    // ── Documents ──
    public function documents()
    {
        return $this->ok(DocumentFile::latest()->get());
    }
    public function storeDocument(Request $r)
    {
        $data = $r->validate([
            'name'       => ['required', 'string', 'max:255'],
            'folder'     => ['nullable', 'string', 'max:255'],
            'visibility' => ['nullable', 'string', 'max:50'],
            'type'       => ['nullable', 'string', 'max:50'],
            'size'       => ['nullable', 'string', 'max:50'],
        ]);
        return $this->ok(DocumentFile::create($this->stamp($data, $r)), 201);
    }

    // ── Meetings ──
    public function meetings()
    {
        return $this->ok(Meeting::latest()->get());
    }
    public function storeMeeting(Request $r)
    {
        $data = $r->validate([
            'title'    => ['required', 'string', 'max:255'],
            'date'     => ['nullable', 'date'],
            'time'     => ['nullable', 'string', 'max:50'],
            'duration' => ['nullable', 'integer'],
            'type'     => ['nullable', 'string', 'max:50'],
            'status'   => ['nullable', 'string', 'max:50'],
        ]);
        return $this->ok(Meeting::create($this->stamp($data, $r)), 201);
    }

    // ── Training: Courses ──
    public function courses()
    {
        return $this->ok(Course::latest()->get());
    }
    public function storeCourse(Request $r)
    {
        $data = $r->validate([
            'title'    => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'duration' => ['nullable', 'string', 'max:50'],
            'rating'   => ['nullable', 'numeric', 'min:0', 'max:5'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);
        return $this->ok(Course::create($this->stamp($data, $r)), 201);
    }
}
