<?php

namespace App\Http\Controllers;

use App\Services\Recap;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Recap $recap): View
    {
        $user = $request->user();

        return $user->isManager()
            ? view('dashboard.manager', $recap->manager())
            : view('dashboard.technician', $recap->technician($user));
    }
}
