<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboardService) {}

    public function index()
    {
        $stats = $this->dashboardService->getStats(auth()->user()->collection_center_id);

        return view('partner.dashboard', compact('stats'));
    }
}
