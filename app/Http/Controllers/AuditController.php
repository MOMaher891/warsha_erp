<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AuditLog;
use App\Models\User;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with('user')->orderBy('created_at', 'desc');

        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where(function($q) use ($term) {
                $q->where('description', 'like', $term)
                  ->orWhere('action', 'like', $term);
            });
        }

        $logs = $query->paginate(20)->withQueryString();
        $users = User::all();

        return view('audit.index', compact('logs', 'users'));
    }

    public function clear(Request $request)
    {
        AuditLog::query()->delete();

        return redirect()->route('audit.index')->with('success', 'تم تنظيف ومسح جميع سجلات الرقابة والتدقيق بالكامل بنجاح.');
    }
}
