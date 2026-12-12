<?php

namespace App\Http\Controllers;

use App\Models\InventoryReport;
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

        // Dashboard statistics (temporary values)
        $stats = [
            'total_items' => 86,
            'low_stock' => 8,
            'expiring_soon' => 6,
            'inventory_value' => 8420,
        ];

        // Stock overview (temporary values)
        $stockOverview = [
            'in_stock' => 62,
            'low_stock' => 8,
            'out' => 3,
            'other' => 13,
        ];

        // Retrieve recent reports
        $recentReports = InventoryReport::with('creator')
            ->latest()
            ->take(3)
            ->get();

        // Retrieve saved reports
        $reportsQuery = InventoryReport::with('creator');

        // Search by report name
        if ($search !== '') {
            $reportsQuery->where('report_name', 'like', "%{$search}%");
        }

        // Filter by report type
        if ($type !== '') {
            $reportsQuery->where('report_type', $type);
        }

        $reports = $reportsQuery
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Available report types
        $reportTypes = [
            'stock_summary' => 'Stock Summary',
            'expiry_report' => 'Expiry Report',
            'inventory_overview' => 'Inventory Overview',
            'low_stock' => 'Low Stock Report',
            'supplier_order' => 'Supplier Order Report',
        ];
        $recentReports = InventoryReport::with('creator')
            ->latest()
            ->take(3)
            ->get();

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

    // public function store(Request $request)
    // {
    //     $validated = $request->validate([
    //         'report_name' => ['required', 'string', 'max:255'],
    //         'report_type' => ['required', 'string'],
    //         'category_id' => ['nullable', 'exists:categories,id'],
    //         'date_from' => ['required', 'date'],
    //         'date_to' => ['required', 'date', 'after_or_equal:date_from'],
    //         'include_current_stock' => ['nullable', 'boolean'],
    //         'include_low_stock' => ['nullable', 'boolean'],
    //         'include_expiry' => ['nullable', 'boolean'],
    //         'include_supplier_orders' => ['nullable', 'boolean'],
    //     ]);

    //     // Report saving and generation logic will be implemented here.

    //     return redirect()
    //         ->route('reports.index')
    //         ->with('success', 'Report configuration submitted successfully.');
    // }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'report_name' => 'required|string|max:255',
            'report_type' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'include_current_stock' => 'nullable|boolean',
            'include_low_stock' => 'nullable|boolean',
            'include_expiry' => 'nullable|boolean',
            'include_supplier_orders' => 'nullable|boolean',
        ]);

        InventoryReport::create([
            'report_name' => $validated['report_name'],
            'report_type' => $validated['report_type'],
            'category_id' => $validated['category_id'] ?? null,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'include_current_stock' => $request->boolean('include_current_stock'),
            'include_low_stock' => $request->boolean('include_low_stock'),
            'include_expiry' => $request->boolean('include_expiry'),
            'include_supplier_orders' => $request->boolean('include_supplier_orders'),
            'created_by' => auth()->id(),
        ]);

        return redirect()
            ->route('reports.index')
            ->with('success', 'Report generated and saved successfully!');
    }
}
