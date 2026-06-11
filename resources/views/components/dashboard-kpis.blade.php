@props(['stats'])
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <div class="kpi-card">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Total Orders</p>
                <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ number_format($stats['orders_total']) }}</p>
            </div>
            <div class="kpi-icon bg-blue-50 text-blue-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" /></svg>
            </div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Pending Reports</p>
                <p class="mt-2 text-3xl font-bold tracking-tight text-violet-700">{{ number_format($stats['pending_reports']) }}</p>
            </div>
            <div class="kpi-icon bg-violet-50 text-violet-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
        </div>
    </div>
    <div class="kpi-card sm:col-span-2 lg:col-span-1">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Revenue (MTD)</p>
                <p class="mt-2 text-3xl font-bold tracking-tight text-emerald-700">₹{{ number_format($stats['revenue_mtd'], 2) }}</p>
            </div>
            <div class="kpi-icon bg-emerald-50 text-emerald-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
        </div>
    </div>
</div>

<div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-slate-800">Orders by Status</h3>
            <p class="text-xs text-slate-500">Current distribution across all bookings</p>
        </div>
        <div class="card-body pt-4">
            <div class="space-y-3">
                @forelse($stats['by_status'] as $status => $count)
                    <div class="flex items-center justify-between rounded-lg bg-slate-50/80 px-4 py-3">
                        <x-status-badge :status="$status" />
                        <span class="text-lg font-semibold text-slate-800">{{ $count }}</span>
                    </div>
                @empty
                    <p class="empty-state">No bookings yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-slate-800">Weekly Volume</h3>
            <p class="text-xs text-slate-500">Last 7 days performance</p>
        </div>
        <div class="overflow-x-auto">
            <table>
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Orders</th>
                        <th class="text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stats['weekly_volume'] as $row)
                    <tr>
                        <td>
                            <span class="font-medium text-slate-800">{{ $row['day'] }}</span>
                            <span class="ml-1 text-xs text-slate-400">{{ $row['date'] }}</span>
                        </td>
                        <td class="font-medium">{{ $row['orders'] }}</td>
                        <td class="text-right font-medium text-emerald-700">₹{{ number_format($row['revenue'], 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
