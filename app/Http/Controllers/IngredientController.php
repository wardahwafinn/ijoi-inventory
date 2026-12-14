<?php

namespace App\Http\Controllers;

use App\Http\Requests\IngredientRequest;
use App\Models\Category;
use App\Models\Ingredient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class IngredientController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->string('status')->toString();

        $query = Ingredient::with('category')
            ->when($search !== '', fn ($query) => $query->whereLike('name', '%'.$search.'%'));

        match ($status) {
            'out' => $query->where('quantity', '<=', 0),
            'low' => $query->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'reorder_level'),
            'in' => $query->where('quantity', '>', 0)->whereColumn('quantity', '>', 'reorder_level'),
            default => null,
        };

        $ingredients = $query->orderBy('name')->orderBy('id')->paginate(10)->withQueryString();
        $counts = Ingredient::toBase()->selectRaw(
            'COUNT(*) AS total,
             COUNT(CASE WHEN quantity > 0 AND quantity <= reorder_level THEN 1 END) AS low,
             COUNT(CASE WHEN quantity <= 0 THEN 1 END) AS out_of_stock'
        )->first();

        return view('stock.index', compact('ingredients', 'counts', 'search', 'status'));
    }

    public function create(): View
    {
        return $this->form(new Ingredient(['quantity' => 0, 'reorder_level' => 0]));
    }

    public function store(IngredientRequest $request): RedirectResponse
    {
        Ingredient::create($request->validated());

        return redirect()->route('stock.index')->with('success', 'Ingredient added successfully');
    }

    public function edit(Ingredient $ingredient): View
    {
        return $this->form($ingredient);
    }

    public function update(IngredientRequest $request, Ingredient $ingredient): RedirectResponse
    {
        $values = $request->validated();

        DB::transaction(function () use ($ingredient, $values): void {
            $ingredient = Ingredient::whereKey($ingredient->getKey())->lockForUpdate()->firstOrFail();

            if ($values['unit'] !== $ingredient->unit && $this->hasRelatedRecords($ingredient)) {
                throw ValidationException::withMessages([
                    'unit' => 'The unit cannot be changed while expiry records, supplier orders or stock movements reference this ingredient.',
                ]);
            }

            $ingredient->update($values);
        });

        return redirect()->route('stock.index')->with('success', 'Ingredient updated successfully');
    }

    public function destroy(Ingredient $ingredient): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($ingredient) {
            $ingredient = Ingredient::whereKey($ingredient->getKey())->lockForUpdate()->firstOrFail();

            // The shared foreign keys cascade, so protect linked records before deleting stock.
            if ($this->hasRelatedRecords($ingredient)) {
                return false;
            }

            return $ingredient->delete();
        });

        if (! $deleted) {
            return redirect()->route('stock.index')
                ->withErrors(['ingredient' => 'This ingredient is linked to expiry records, supplier orders or stock movements and cannot be deleted.']);
        }

        return redirect()->route('stock.index')->with('success', 'Ingredient deleted successfully');
    }

    private function hasRelatedRecords(Ingredient $ingredient): bool
    {
        return $ingredient->expiryRecords()->exists()
            || DB::table('supplier_order_items')->where('ingredient_id', $ingredient->id)->exists()
            || DB::table('stock_movements')->where('ingredient_id', $ingredient->id)->exists();
    }

    private function form(Ingredient $ingredient): View
    {
        return view('stock.form', [
            'ingredient' => $ingredient,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
