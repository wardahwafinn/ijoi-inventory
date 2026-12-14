<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpiryRecordRequest;
use App\Models\ExpiryAuditLog;
use App\Models\ExpiryRecord;
use App\Models\Ingredient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Module 2: Monitoring Product Expiration Dates (CRUD).
 *
 * Security: anyone logged in can view and add batches; only the manager can
 * edit or delete (see ExpiryRecordPolicy). Every change is written to the
 * audit log in the same transaction, so a change is never saved without its log entry.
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
        $soon = today()->addDays(ExpiryRecord::NEAR_EXPIRY_DAYS)->toDateString();
        $counts = ExpiryRecord::toBase()->selectRaw(
            'COUNT(*) AS total,
             SUM(CASE WHEN expiry_date < ? THEN 1 ELSE 0 END) AS expired,
             SUM(CASE WHEN expiry_date >= ? AND expiry_date <= ? THEN 1 ELSE 0 END) AS near_expiry,
             SUM(CASE WHEN expiry_date > ? THEN 1 ELSE 0 END) AS fresh',
            [$today, $today, $soon, $soon]
        )->first();
        $stats = [
            'total' => (int) $counts->total,
            'near_expiry' => (int) $counts->near_expiry,
            'expired' => (int) $counts->expired,
            'fresh' => (int) $counts->fresh,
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
        DB::transaction(function () use ($request) {
            $record = ExpiryRecord::create([
                ...$request->validated(),
                'inventory_status' => $request->validated('inventory_status', 'active'),
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);

            ExpiryAuditLog::write('created', $record, $request->user());
        });

        return redirect()->route('expiry.index')->with('success', 'Record added successfully');
    }

    /** Read: one record. */
    public function show(ExpiryRecord $record): View
    {
        $record->load('ingredient.category', 'creator', 'updater', 'auditLogs.user');

        return view('expiry.show', compact('record'));
    }

    /** Update: show the form. */
    public function edit(ExpiryRecord $record): View
    {
        Gate::authorize('update', $record);

        return view('expiry.edit', [
            'record' => $record,
            'ingredients' => $this->ingredientOptions(),
        ]);
    }

    /** Update: save changes. */
    public function update(ExpiryRecordRequest $request, ExpiryRecord $record): RedirectResponse
    {
        // The role check happens in ExpiryRecordRequest::authorize().
        $record->fill([...$request->validated(), 'updated_by' => $request->user()->id]);
        $changes = $this->describeChanges($record);

        DB::transaction(function () use ($record, $changes, $request) {
            $record->save();

            if ($changes) {
                ExpiryAuditLog::write('updated', $record, $request->user(), $changes);
            }
        });

        return redirect()->route('expiry.show', $record)->with('success', 'Record updated successfully');
    }

    /** Delete. */
    public function destroy(Request $request, ExpiryRecord $record): RedirectResponse
    {
        Gate::authorize('delete', $record);

        DB::transaction(function () use ($record, $request) {
            ExpiryAuditLog::write('deleted', $record, $request->user());
            $record->delete();
        });

        return redirect()->route('expiry.index')->with('success', 'Record deleted successfully');
    }

    /** Audit log: every change, newest first (manager only, see routes/web.php). */
    public function auditLog(): View
    {
        $logs = ExpiryAuditLog::with('user', 'record')->latest('id')->paginate(20);

        return view('expiry.audit-log', compact('logs'));
    }

    private function ingredientOptions()
    {
        return Ingredient::orderBy('name')->get(['id', 'name', 'unit']);
    }

    /** Changed fields as {"field": [old, new]}, in words people can read. */
    private function describeChanges(ExpiryRecord $record): array
    {
        $changes = [];

        foreach (array_keys($record->getDirty()) as $field) {
            if (array_key_exists($field, ExpiryAuditLog::FIELD_LABELS)) {
                $changes[$field] = [
                    $this->readableValue($field, $record->getOriginal($field)),
                    $this->readableValue($field, $record->getAttribute($field)),
                ];
            }
        }

        return $changes;
    }

    private function readableValue(string $field, mixed $value): ?string
    {
        return match (true) {
            $value === null || $value === '' => null,
            $field === 'ingredient_id' => Ingredient::whereKey($value)->value('name'),
            $field === 'inventory_status' => ExpiryRecord::INVENTORY_STATUSES[$value] ?? $value,
            $field === 'quantity' => rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.'),
            $value instanceof \DateTimeInterface => $value->format('d M Y'),
            default => (string) $value,
        };
    }
}
