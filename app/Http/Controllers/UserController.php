<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()->with('roles');

        // Фильтр по роли
        if ($roleName = $request->query('role')) {
            if (Role::where('name', $roleName)->exists()) {
                $query->role($roleName);
            }
        }

        // Фильтр по статусу
        $status = $request->query('status');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        // Поиск по name/email
        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
            );
        }

        $users = $query->orderBy('name')->paginate(20)->withQueryString();

        // Для фильтра по роли в view
        $roles = Role::orderBy('name')->get();

        return view('users.index', compact('users', 'roles'));
    }
}
