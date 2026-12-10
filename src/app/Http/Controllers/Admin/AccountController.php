<?php

namespace App\Http\Controllers\Admin;

use App\Models\Tournament;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AccountController
{
    public function show(Request $request)
    {
        abort_unless($request->user()->role === 'super_admin', 403);

        return Inertia::render('Admin/Accounts', ['accounts' => User::orderBy('name')->get(['id', 'name', 'email', 'role', 'suspended']), 'tournaments' => Tournament::orderBy('starts_at')->get(['id', 'name', 'location', 'slug'])]);
    }

    public function status(Request $request, User $user)
    {
        abort_unless($request->user()->role === 'super_admin' && $user->role === 'organizer', 403);
        $request->validate(['suspended' => 'required|boolean']);
        $user->suspended = $request->boolean('suspended');
        $user->save();

        return back();
    }
}
