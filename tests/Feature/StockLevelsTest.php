<?php

namespace Tests\Feature;

use App\Models\ExpiryRecord;
use App\Models\Ingredient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockLevelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_pages_require_login(): void
    {
        $this->get(route('stock.index'))->assertRedirect(route('login'));
        $this->get(route('stock.create'))->assertRedirect(route('login'));
    }

    public function test_stock_search_and_status_filter_include_the_reorder_boundary(): void
    {
        Ingredient::factory()->create(['name' => 'Basmati Rice', 'quantity' => 5, 'reorder_level' => 5]);
        Ingredient::factory()->create(['name' => 'Jasmine Rice', 'quantity' => 0, 'reorder_level' => 5]);
        Ingredient::factory()->create(['name' => 'Brown Rice', 'quantity' => 6, 'reorder_level' => 5]);
        Ingredient::factory()->create(['name' => 'Flour', 'quantity' => 2, 'reorder_level' => 5]);

        $this->withoutVite()->actingAs(User::factory()->create())
            ->get(route('stock.index', ['q' => 'RICE', 'status' => 'low']))
            ->assertOk()
            ->assertSee('Basmati Rice')
            ->assertDontSee('Jasmine Rice')
            ->assertDontSee('Brown Rice')
            ->assertDontSee('Flour');
    }

    public function test_an_ingredient_can_be_added_updated_and_deleted_from_stock(): void
    {
        $this->withoutVite()->actingAs(User::factory()->create());
        $values = ['name' => 'Coconut Milk', 'category_id' => '', 'unit' => 'L', 'quantity' => '12.50', 'reorder_level' => '4.00'];

        $this->get(route('stock.create'))->assertOk();
        $this->post(route('stock.store'), $values)->assertRedirect(route('stock.index'));
        $ingredient = Ingredient::where('name', 'Coconut Milk')->firstOrFail();
        $this->assertSame('12.50', $ingredient->quantity);
        $this->assertNull($ingredient->category_id);

        $this->get(route('stock.edit', $ingredient))->assertOk();
        $this->put(route('stock.update', $ingredient), [...$values, 'quantity' => '0'])
            ->assertRedirect(route('stock.index'));
        $this->assertSame('0.00', $ingredient->refresh()->quantity);

        $this->delete(route('stock.destroy', $ingredient))->assertRedirect(route('stock.index'));
        $this->assertModelMissing($ingredient);
    }

    public function test_stock_rejects_negative_quantities_and_excess_decimal_places(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('stock.store'), ['name' => 'Flour', 'unit' => 'kg', 'quantity' => '-1', 'reorder_level' => '1.001'])
            ->assertSessionHasErrors(['quantity', 'reorder_level']);

        $this->assertDatabaseMissing('ingredients', ['name' => 'Flour']);
    }

    public function test_deleting_stock_preserves_linked_expiry_batches(): void
    {
        $ingredient = Ingredient::factory()->create();
        $batch = ExpiryRecord::factory()->for($ingredient)->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('stock.destroy', $ingredient))
            ->assertRedirect(route('stock.index'))
            ->assertSessionHasErrors('ingredient');

        $this->assertModelExists($ingredient);
        $this->assertModelExists($batch);
    }

    public function test_a_linked_ingredient_can_change_quantity_but_not_unit(): void
    {
        $ingredient = Ingredient::factory()->create(['unit' => 'kg', 'quantity' => 5]);
        $batch = ExpiryRecord::factory()->for($ingredient)->create(['unit' => 'kg', 'quantity' => 2]);
        $this->actingAs(User::factory()->create());
        $values = ['name' => $ingredient->name, 'unit' => 'kg', 'quantity' => '7.20', 'reorder_level' => '5.00'];

        $this->put(route('stock.update', $ingredient), [...$values, 'unit' => 'g'])
            ->assertSessionHasErrors('unit');

        $this->assertSame('kg', $ingredient->refresh()->unit);
        $this->assertSame('5.00', $ingredient->quantity);

        $this->put(route('stock.update', $ingredient), $values)
            ->assertRedirect(route('stock.index'))
            ->assertSessionDoesntHaveErrors();

        $this->assertSame('7.20', $ingredient->refresh()->quantity);
        $this->assertDatabaseHas('expiry_records', [
            'id' => $batch->id, 'ingredient_id' => $ingredient->id, 'unit' => 'kg', 'quantity' => 2,
        ]);
    }

    public function test_deleting_stock_preserves_linked_movements(): void
    {
        $ingredient = Ingredient::factory()->create();
        DB::table('stock_movements')->insert([
            'ingredient_id' => $ingredient->id,
            'movement_type' => 'in',
            'quantity' => 1,
        ]);

        $this->actingAs(User::factory()->create())
            ->delete(route('stock.destroy', $ingredient))
            ->assertRedirect(route('stock.index'))
            ->assertSessionHasErrors('ingredient');

        $this->assertModelExists($ingredient);
        $this->assertDatabaseHas('stock_movements', ['ingredient_id' => $ingredient->id]);
    }
}
