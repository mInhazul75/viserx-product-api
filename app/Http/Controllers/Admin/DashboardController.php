<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Services\DashboardService;
use Illuminate\Contracts\View\View;

class DashboardController
{
    public function __construct(private readonly DashboardService $dashboardService)
    {
    }

    public function index(): View
    {
        return view('admin.dashboard', $this->dashboardService->summary());
    }
}
