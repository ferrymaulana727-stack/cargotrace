<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            abort(403, 'Only administrators can view audit logs.');
        }

        $query = AuditLog::with('user')->latest();

        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }

        if ($request->filled('entity_type')) {
            $query->where('entity_type', 'like', "%{$request->input('entity_type')}%");
        }

        $logs = $query->paginate(20)->withQueryString();

        return view('audit_logs.index', compact('logs'));
    }
}
