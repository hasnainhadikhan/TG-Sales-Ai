<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PortalController extends Controller
{
    private function ok($data, $code = 200) { return response()->json(['success' => true, 'data' => $data], $code); }

    public function login(Request $r)
    {
        $r->validate(['email' => 'required|email', 'password' => 'required']);
        $client = Client::where('email', $r->email)->first();
        if (!$client || (!$client->portal_password || !Hash::check($r->password, $client->portal_password))) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }
        return $this->ok([
            'client' => $client,
            'token'  => base64_encode($client->id.'|'.now()->timestamp), // demo token
        ]);
    }

    public function projects(Request $r)
    {
        // In production, resolve client from the portal token; demo returns via ?client_id
        $q = Project::query();
        if ($r->filled('client_id')) $q->where('client_id', $r->client_id);
        return $this->ok($q->get());
    }

    public function project($id)
    {
        return $this->ok(Project::findOrFail($id));
    }
}
