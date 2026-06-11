<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function getStats(?int $centerId = null): array
    {
        $query = Booking::query();

        if ($centerId) {
            $query->where('collection_center_id', $centerId);
        }

        $base = clone $query;

        return [
            'orders_total' => (clone $base)->where('status', '!=', 'cancelled')->count(),
            'pending_reports' => (clone $base)->whereIn('status', ['collected', 'in_lab'])->count(),
            'revenue_mtd' => (clone $base)
                ->where('status', '!=', 'cancelled')
                ->whereMonth('booked_at', now()->month)
                ->whereYear('booked_at', now()->year)
                ->sum('total_amount'),
            'by_status' => (clone $base)
                ->selectRaw('status, count(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status'),
            'weekly_volume' => $this->weeklyVolume($centerId),
        ];
    }

    private function weeklyVolume(?int $centerId): array
    {
        $start = now()->subDays(6)->startOfDay();
        $end = now()->endOfDay();

        $query = Booking::query()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('booked_at', [$start, $end]);

        if ($centerId) {
            $query->where('collection_center_id', $centerId);
        }

        $rows = $query
            ->select(
                DB::raw('DATE(booked_at) as day'),
                DB::raw('COUNT(*) as orders'),
                DB::raw('SUM(total_amount) as revenue')
            )
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $volume = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $key = $date->toDateString();
            $row = $rows->get($key);

            $volume[] = [
                'day' => $date->format('D'),
                'date' => $key,
                'orders' => (int) ($row->orders ?? 0),
                'revenue' => (float) ($row->revenue ?? 0),
            ];
        }

        return $volume;
    }
}
