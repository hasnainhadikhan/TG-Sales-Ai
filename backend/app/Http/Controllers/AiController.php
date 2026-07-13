<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiController extends Controller
{
    private function ask(string $prompt, int $maxTokens = 1024): string
    {
        $key = config('services.anthropic.key');
        if (!$key) {
            return "AI is not configured. Set ANTHROPIC_API_KEY in the backend .env to enable this feature.";
        }
        $resp = Http::withHeaders([
            'x-api-key'         => $key,
            'anthropic-version' => '2023-06-01',
            'content-type'      => 'application/json',
        ])->timeout(60)->post('https://api.anthropic.com/v1/messages', [
            'model'      => config('services.anthropic.model', 'claude-sonnet-5'),
            'max_tokens' => $maxTokens,
            'messages'   => [['role' => 'user', 'content' => $prompt]],
        ]);
        return $resp->json('content.0.text', 'No response.');
    }

    public function salesResearch(Request $r)
    {
        $r->validate(['company_name' => 'required|string']);
        $text = $this->ask("Research the company \"{$r->company_name}\" for a B2B sales call. Provide: overview, industry, likely size, pain points, and 3 talking points.");
        return response()->json(['success' => true, 'data' => $text]);
    }

    public function meetingSummary(Request $r)
    {
        $r->validate(['raw_notes' => 'required|string']);
        $text = $this->ask("Summarize these meeting notes into Agenda, Decisions, and Action Items:\n\n{$r->raw_notes}");
        return response()->json(['success' => true, 'data' => $text]);
    }

    public function followupEmail(Request $r)
    {
        $ctx = json_encode($r->input('deal_context'));
        $text = $this->ask("Write a concise, friendly B2B follow-up email for this deal context: {$ctx}");
        return response()->json(['success' => true, 'data' => $text]);
    }

    public function dealInsights(Request $r)
    {
        $text = $this->ask("For deal ID {$r->input('deal_id')}, suggest the next best action and key risks in a short list.");
        return response()->json(['success' => true, 'data' => $text]);
    }

    public function generateJD(Request $r)
    {
        $text = $this->ask("Generate a professional job description from this info: " . json_encode($r->all()));
        return response()->json(['success' => true, 'data' => $text]);
    }

    public function generateSOP(Request $r)
    {
        $text = $this->ask("Generate a step-by-step SOP from this description: " . json_encode($r->all()));
        return response()->json(['success' => true, 'data' => $text]);
    }

    public function projectRisk(Request $r)
    {
        $text = $this->ask("Analyze risks for project ID {$r->input('project_id')} and suggest mitigations.");
        return response()->json(['success' => true, 'data' => $text]);
    }

    public function budgetAnomaly(Request $r)
    {
        $text = $this->ask("Detect budget anomalies in this data and explain: " . json_encode($r->all()));
        return response()->json(['success' => true, 'data' => $text]);
    }
}
