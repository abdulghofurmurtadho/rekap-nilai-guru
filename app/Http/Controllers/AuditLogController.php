<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $userId = Auth::id();
        $actionFilter = trim((string) $request->query('action', ''));
        $search = trim((string) $request->query('q', ''));

        $availableActions = AuditLog::ownedBy($userId)
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $query = AuditLog::ownedBy($userId)->orderByDesc('created_at')->orderByDesc('id');

        if ($actionFilter !== '') {
            $query->where('action', $actionFilter);
        }

        if ($search !== '') {
            $query->where('summary_text', 'like', "%{$search}%");
        }

        $logs = $query->paginate(30)->withQueryString();

        return view('audit-logs.index', compact(
            'logs',
            'availableActions',
            'actionFilter',
            'search',
        ));
    }
}
