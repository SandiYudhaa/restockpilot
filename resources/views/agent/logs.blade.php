@extends('layouts.app')

@section('title', 'Audit Trail AI')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-xl font-semibold">Audit Trail &amp; Transparansi Agen AI</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Rekam jejak kronologis setiap sesi analisis, pemanggilan tool database, keputusan AI, serta verifikasi Human-in-the-Loop.</p>
    </div>

    <div class="space-y-6">
        @forelse ($logs as $runId => $steps)
            @php
                $chronological = $steps->reverse()->values();
                $startedAt = optional($chronological->first())->created_at;
            @endphp
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div>
                        <p class="text-xs font-mono text-slate-500 dark:text-slate-400">Run ID: {{ $runId }}</p>
                        <p class="text-sm font-semibold mt-0.5">{{ $chronological->count() }} Langkah Tercatat</p>
                    </div>
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        {{ optional($startedAt)->format('d M Y H:i:s') }} WIB
                    </span>
                </div>

                <ol class="space-y-4 border-l-2 border-slate-200 dark:border-slate-800 pl-4">
                    @foreach ($chronological as $step)
                        @php
                            $stepBadge = match ($step->step_type) {
                                'TOOL_CALL' => 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300',
                                'AI_DECISION' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-950 dark:text-indigo-300',
                                'HITL_APPROVED', 'HITL_EDITED_APPROVED' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
                                'HITL_REJECTED', 'AGENT_ERROR' => 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300',
                                default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                            };
                        @endphp
                        <li class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="px-2 py-0.5 rounded-md font-medium {{ $stepBadge }}">{{ $step->step_type }}</span>
                                @if ($step->tool_name)
                                    <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ $step->tool_name }}</span>
                                @endif
                                <span class="text-slate-400">{{ $step->created_at->format('H:i:s') }}</span>
                            </div>

                            <p class="text-sm leading-relaxed text-justify text-slate-700 dark:text-slate-300 whitespace-pre-line">
                                {{ $step->summary }}
                            </p>

                            @if (!empty($step->payload))
                                <details class="text-xs">
                                    <summary class="cursor-pointer text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white select-none">
                                        Lihat Data Payload JSON
                                    </summary>
                                    <pre class="mt-2 p-3 rounded-xl bg-slate-950 text-slate-100 overflow-x-auto text-[11px] leading-relaxed">{{ json_encode($step->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </details>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @empty
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 text-sm text-slate-500">
                Belum ada riwayat eksekusi Agen AI.
            </div>
        @endforelse
    </div>
</div>
@endsection