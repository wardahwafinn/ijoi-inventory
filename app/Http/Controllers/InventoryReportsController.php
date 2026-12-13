<?php

namespace App\Http\Controllers;

use App\Models\InventoryReport;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\ExpiryRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

    public function show($id)
    {
        $report = InventoryReport::findOrFail($id);

        // Retrieve ingredients using saved report filters
        $ingredients = $this->getReportIngredients($report);

        // Summary statistics
        $stats = [
            'total_items' => $ingredients->count(),

            'low_stock' => $ingredients->filter(function ($item) {
                return $item->quantity > 0 &&
                    $item->quantity <= $item->reorder_level;
            })->count(),

            'out_of_stock' => $ingredients->filter(function ($item) {
                return $item->quantity <= 0;
            })->count(),

            'inventory_value' => $ingredients->sum(function ($item) {
                return $item->quantity * $item->unit_price;
            }),
        ];

        // Category breakdown follows filtered inventory details
        $categoryBreakdown = $ingredients
            ->groupBy(function ($item) {
                return $item->category_name ?? 'Uncategorized';
            })
            ->map(function ($items, $categoryName) {
                return (object) [
                    'category_name' => $categoryName,
                    'total' => $items->count(),
                ];
            })
            ->sortByDesc('total')
            ->values();

        // Stock movement
        $stockMovement = collect();

        // Inventory details
        $inventoryDetails = $ingredients;

        // Chart data
        $categoryLabels = $categoryBreakdown
            ->pluck('category_name')
            ->values()
            ->all();

        $categoryValues = $categoryBreakdown
            ->pluck('total')
            ->values()
            ->all();

        $stockLabels = $stockMovement
            ->pluck('month')
            ->values()
            ->all();

        $stockValues = $stockMovement
            ->pluck('total')
            ->values()
            ->all();

        return view('inventory.show', compact(
            'report',
            'stats',
            'categoryBreakdown',
            'inventoryDetails',
            'stockMovement',
            'categoryLabels',
            'categoryValues',
            'stockLabels',
            'stockValues'
        ));
    }




    public function export($id)
    {
        $report = InventoryReport::findOrFail($id);

        // Use the same filtered data as the report details page
        $ingredients = $this->getReportIngredients($report);

        // Calculate summary using the same records
        $stats = [
            'total_items' => $ingredients->count(),

            'low_stock' => $ingredients->filter(function ($item) {
                return $item->quantity > 0 &&
                    $item->quantity <= $item->reorder_level;
            })->count(),

            'out_of_stock' => $ingredients->filter(function ($item) {
                return $item->quantity <= 0;
            })->count(),

            'inventory_value' => $ingredients->sum(function ($item) {
                return $item->quantity * $item->unit_price;
            }),
        ];

        // $filename = 'inventory-report-' . $report->id . '.csv';
        $filename = \Illuminate\Support\Str::slug($report->report_name) . '.csv';

        return response()->streamDownload(function () use (
            $report,
            $ingredients,
            $stats
        ) {

            $file = fopen('php://output', 'w');

            // Report title
            fputcsv($file, ['Report Title', $report->report_name]);
            fputcsv($file, []);

            // Summary
            fputcsv($file, ['Total Items', $stats['total_items']]);
            fputcsv($file, ['Low Stock', $stats['low_stock']]);
            fputcsv($file, ['Out of Stock', $stats['out_of_stock']]);
            fputcsv($file, [
                'Inventory Value',
                number_format($stats['inventory_value'], 2, '.', '')
            ]);

            fputcsv($file, []);

            // Inventory Details
            fputcsv($file, ['Inventory Details']);

            fputcsv($file, [
                'Ingredient',
                'Category',
                'Quantity',
                'Unit',
                'Reorder Level',
                'Unit Price',
                'Total Value'
            ]);

            foreach ($ingredients as $item) {
                fputcsv($file, [
                    $item->name,
                    $item->category_name ?? 'Uncategorized',
                    $item->quantity,
                    $item->unit,
                    $item->reorder_level,
                    $item->unit_price,
                    number_format(
                        $item->quantity * $item->unit_price,
                        2,
                        '.',
                        ''
                    )
                ]);
            }

            fclose($file);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }


    public function edit($id)
    {
        $report = InventoryReport::findOrFail($id);

        $categories = Category::all();

        $stats = [
            'total' => Ingredient::count(),
            'low_stock' => Ingredient::whereColumn('quantity', '<=', 'reorder_level')
                ->where('quantity', '>', 0)->count(),
            'expiring' => ExpiryRecord::whereDate('expiry_date', '<=', now()->addDays(7))
                ->whereDate('expiry_date', '>=', now())->count(),
        ];

        return view('inventory.edit', compact('report', 'categories', 'stats'));
    }

    public function update(Request $request, $id)
    {
        $report = InventoryReport::findOrFail($id);

        $validated = $request->validate([
            'report_name' => 'required|string|max:255',
            'report_type' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        $report->update([
            ...$validated,
            'include_current_stock' => $request->boolean('include_current_stock'),
            'include_low_stock' => $request->boolean('include_low_stock'),
            'include_expiry' => $request->boolean('include_expiry'),
            'include_supplier_orders' => $request->boolean('include_supplier_orders'),
        ]);

        return redirect()->route('reports.show', $report->id)
            ->with('success', 'Report updated successfully!');
    }

    public function destroy($id)
    {
        $report = InventoryReport::findOrFail($id);

        $report->delete();

        return redirect()->route('reports.index')
            ->with('success', 'Report deleted successfully!');
    }


    private function getReportIngredients($report)
    {
        $query = DB::table('ingredients')
            ->leftJoin('categories', 'ingredients.category_id', '=', 'categories.id')
            ->select(
                'ingredients.id',
                'ingredients.name',
                'categories.name as category_name',
                'ingredients.quantity',
                'ingredients.unit',
                'ingredients.reorder_level',
                'ingredients.unit_price'
            );

        // Apply selected category
        if ($report->category_id) {
            $query->where('ingredients.category_id', $report->category_id);
        }

        $includeCurrent = $report->include_current_stock;
        $includeLow = $report->include_low_stock;
        $includeExpiry = $report->include_expiry;

        // Apply selected inventory sections
        if (!$includeCurrent) {

            if (!$includeLow && !$includeExpiry) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where(function ($filter) use ($includeLow, $includeExpiry) {

                    if ($includeLow) {
                        $filter->where(function ($low) {
                            $low->where('ingredients.quantity', '>', 0)
                                ->whereColumn(
                                    'ingredients.quantity',
                                    '<=',
                                    'ingredients.reorder_level'
                                );
                        });
                    }

                    if ($includeExpiry) {
                        $expiryFilter = function ($expiry) {
                            $expiry->whereExists(function ($subquery) {
                                $subquery->select(DB::raw(1))
                                    ->from('expiry_records')
                                    ->whereColumn(
                                        'expiry_records.ingredient_id',
                                        'ingredients.id'
                                    )
                                    ->whereDate(
                                        'expiry_records.expiry_date',
                                        '<=',
                                        now()->addDays(7)
                                    );
                            });
                        };

                        if ($includeLow) {
                            $filter->orWhere($expiryFilter);
                        } else {
                            $filter->where($expiryFilter);
                        }
                    }
                });
            }
        }

        return $query->distinct()->get();
    }
}
