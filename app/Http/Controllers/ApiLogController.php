<?php

namespace App\Http\Controllers;

use App\Models\Apilog;
use Illuminate\Http\Request;

class ApiLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = Apilog::with('user')
            ->when($request->method_filter, fn($q, $v) => $q->where('method', $v))
            ->when($request->status_code,   fn($q, $v) => $q->where('status_code', $v))
            ->when($request->ip,            fn($q, $v) => $q->where('ip_address', 'like', "%{$v}%"))
            ->when($request->date_from,     fn($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->date_to,       fn($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->orderByDesc('created_at')
            ->paginate(50);

        return response()->json($logs);
    }

    public function stats()
    {
        return response()->json([
            'total_requests'   => Apilog::count(),
            'requests_today'   => Apilog::whereDate('created_at', today())->count(),
            'avg_response_time'=> Apilog::avg('response_time'),
            'errors_5xx'       => Apilog::where('status_code', '>=', 500)->count(),
            'top_endpoints'    => Apilog::selectRaw('url, count(*) as hits')
                ->groupBy('url')
                ->orderByDesc('hits')
                ->limit(10)
                ->get(),
            'requests_by_method' => Apilog::selectRaw('method, count(*) as count')
                ->groupBy('method')
                ->get(),
        ]);
    }

    public function show(Apilog $log)
    {
        return response()->json($log->load('user'));
    }
}
