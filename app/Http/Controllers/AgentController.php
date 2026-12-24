<?php

namespace App\Http\Controllers;

use App\Models\AgentActionLog;
use App\Services\RestockAgentService;
use Illuminate\Http\Request;
use Throwable;

class AgentController extends Controller
{
    public function run(Request $request, RestockAgentService $agentService)
    {
        $data = $request->validate([
            'scenario_prompt' => 'nullable|string|max:500',
        ]);

        try {
            $result = $agentService->runProcurementAnalysis(
                auth()->user(),
                $data['scenario_prompt'] ?? null
            );

            $poCount = count($result['created_po_ids']);
            $badge = $poCount > 0
                ? "{$poCount} Draf PO baru berhasil disusun dan menunggu persetujuan Anda."
                : 'Analisis selesai tanpa draf PO baru.';

            return redirect()
                ->route('dashboard')
                ->with('success', $badge)
                ->with('agent_summary', $result['summary']);
        } catch (Throwable $e) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Agen AI gagal berjalan: ' . $e->getMessage());
        }
    }

    public function logs()
    {
        $logs = AgentActionLog::where('user_id', auth()->id())
            ->latest()
            ->take(100)
            ->get()
            ->groupBy('run_id');

        return view('agent.logs', compact('logs'));
    }
}