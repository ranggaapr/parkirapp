<?php

namespace App\Http\Controllers;

use App\Models\ParkirLocation;
use App\Models\ParkirTransaction;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Display the main dashboard with parking summary.
     */
    public function index()
    {
        $locations = ParkirLocation::all();
        $totalLocations = $locations->count();

        $todayTransactions = ParkirTransaction::whereDate('masuk', Carbon::today())->count();
        $currentlyParked = ParkirTransaction::whereNull('keluar')->count();
        $todayRevenue = ParkirTransaction::whereDate('keluar', Carbon::today())
            ->whereNotNull('total_bayar')
            ->sum('total_bayar');

        $recentTransactions = ParkirTransaction::with(['location', 'vehicleType'])
            ->orderByDesc('masuk')
            ->limit(10)
            ->get();

        return view('pages.dashboard.index', compact(
            'locations',
            'totalLocations',
            'todayTransactions',
            'currentlyParked',
            'todayRevenue',
            'recentTransactions'
        ));
    }
}
