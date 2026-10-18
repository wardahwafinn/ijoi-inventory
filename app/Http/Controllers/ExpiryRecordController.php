<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpiryRecordRequest;
use App\Models\ExpiryRecord;
use App\Models\Ingredient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Module 2: Monitoring Product Expiration Dates (CRUD).
 */
class ExpiryRecordController extends Controller
{
    /** Read: list with search, status filter and summary cards. */
    public function index(Request $request): View
    {
        $search = $request->string('q')->toString();
        $status = $request->input('status');
        if (! array_key_exists((string) $status, ExpiryRecord::EXPIRY_STATUSES)) {
            $status = null;
        }

        $records = ExpiryRecord::with('ingredient')
            ->search($search)
            ->withExpiryStatus($status)
            ->orderBy('expiry_date')
            ->paginate(10)
            ->withQueryString();

        // All four summary numbers in one query (each query to Supabase costs ~0.1s).
        $today = today()->toDateString();
        $soon = today()->addDays(ExpiryRecord::EXPIRING_SOON_DAYS)->toDateString();
        $counts = ExpiryRecord::toBase()->selectRaw(
            'COUNT(*) AS total,
             SUM(CASE WHEN expiry_date < ? THEN 1 ELSE 0 END) AS expired,
             SUM(CASE WHEN expiry_date >= ? AND expiry_date <= ? THEN 1 ELSE 0 END) AS expiring,
             SUM(CASE WHEN expiry_date > ? THEN 1 ELSE 0 END) AS safe',
            [$today, $today, $soon, $soon]
        )->first();
        $stats = [
            'total' => (int) $counts->total,
            'expiring' => (int) $counts->expiring,
            'expired' => (int) $counts->expired,
            'safe' => (int) $counts->safe,
        ];

        return view('expiry.index', compact('records', 'stats', 'search', 'status'));
    }

    /** Create: show the form. */
    public function create(): View
    {
        return view('expiry.create', [
            'record' => new ExpiryRecord(['received_date' => today(), 'inventory_status' => 'active']),
            'ingredients' => $this->ingredientOptions(),
        ]);
    }

    /** Create: save the new record. */
    public function store(ExpiryRecordRequest $request): RedirectResponse
    {
        ExpiryRecord::create([
            ...$request->validated(),
            'inventory_status' => $request->validated('inventory_status', 'active'),
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('expiry.index')->with('success', 'Record added successfully');
    }

    /** Read: one record. */
    public function show(ExpiryRecord $record): View
    {
        $record->load('ingredient.category', 'creator', 'updater');

        return view('expiry.show', compact('record'));
    }

    /** Update: show the form. */
    public function edit(ExpiryRecord $record): View
    {
        return view('expiry.edit', [
            'record' => $record,
            'ingredients' => $this->ingredientOptions(),
        ]);
    }

    /** Update: save changes. */
    public function update(ExpiryRecordRequest $request, ExpiryRecord $record): RedirectResponse
    {
        $record->update([
            ...$request->validated(),
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('expiry.show', $record)->with('success', 'Record updated successfully');
    }

    /** Delete. */
    public function destroy(ExpiryRecord $record): RedirectResponse
    {
        $record->delete();

        return redirect()->route('expiry.index')->with('success', 'Record deleted successfully');
    }

    private function ingredientOptions()
    {
        return Ingredient::orderBy('name')->get(['id', 'name', 'unit']);
    }
}
