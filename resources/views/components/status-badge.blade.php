@props(['status'])
@php
$statusValue = $status instanceof \BackedEnum ? $status->value : $status;
$colors = [
    'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
    'collected' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
    'in_lab' => 'bg-violet-50 text-violet-700 ring-violet-600/20',
    'reported' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    'cancelled' => 'bg-red-50 text-red-700 ring-red-600/20',
];
$labels = [
    'pending' => 'Pending',
    'collected' => 'Collected',
    'in_lab' => 'In Lab',
    'reported' => 'Reported',
    'cancelled' => 'Cancelled',
];
@endphp
<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $colors[$statusValue] ?? 'bg-slate-50 text-slate-600 ring-slate-500/20' }}">
    {{ $labels[$statusValue] ?? $statusValue }}
</span>
