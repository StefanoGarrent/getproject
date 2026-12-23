<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Setting;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __invoke(int $id): View
    {
        $project = Project::findOrFail($id);
        $company = Setting::company();
        $tax = (int) bcround(bcdiv(bcmul((string) $project->value, $company['tax_percent'], 4), '100', 4), 0);
        $year = $project->letter_date?->year ?? now()->year;

        return view('print.invoice', [
            'project' => $project,
            'company' => $company,
            'number' => sprintf('INV/%d/%04d', $year, $project->id),
            'tax' => $tax,
            'total' => $project->value + $tax,
        ]);
    }
}
