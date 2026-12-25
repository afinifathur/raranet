<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PlaceholderModuleController extends Controller
{
    public function employees(): View
    {
        Gate::authorize('dashboard.view');

        return view('employees.index');
    }

    public function inventories(): View
    {
        Gate::authorize('dashboard.view');

        return view('inventories.index');
    }
}
