<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\ExpiryRecord;
use Illuminate\Http\Request;

class InventoryReportsController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('q')->toString();
        $type = $request->string('type')->toString();

        // Replace these placeholder values with real database queries when ready
        $stats = [
            'total_items' => 86,
            'low_stock' => 8,
            'expiring_soon' => 6,
            'inventory_value' => 8420,
        ];

        $stockOverview = [
            'in_stock' => 62,
            'low_stock' => 8,
            'out' => 3,
            'other' => 13,
        ];

        $recentReports = collect(); // e.g. Report::latest()->take(3)->get()
        $reports = collect();       // e.g. Report::query()->...->paginate(10)

        $reportTypes = [
            'stock_summary' => 'Stock summary',
            'expiry_report' => 'Expiry report',
            'inventory_overview' => 'Inventory overview',
        ];

        return view('inventory.dashboard', compact(
            'stats',
            'stockOverview',
            'recentReports',
            'reports',
            'reportTypes',
            'search',
            'type'
        ));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        $stats = [
            'total' => Ingredient::count(),
            'low_stock' => Ingredient::whereColumn('quantity', '<=', 'reorder_level')->count(),
            'expiring' => ExpiryRecord::whereDate('expiry_date', '>=', now())
                ->whereDate('expiry_date', '<=', now()->addDays(7))
                ->count(),
        ];

        return view('inventory.report', compact('categories', 'stats'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'report_name' => ['required', 'string', 'max:255'],
            'report_type' => ['required', 'string'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'include_current_stock' => ['nullable', 'boolean'],
            'include_low_stock' => ['nullable', 'boolean'],
            'include_expiry' => ['nullable', 'boolean'],
            'include_supplier_orders' => ['nullable', 'boolean'],
        ]);

        // Report saving and generation logic will be implemented here.

        return redirect()
            ->route('reports.index')
            ->with('success', 'Report configuration submitted successfully.');
    }
}
