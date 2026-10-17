<?php

namespace Tests\Feature;

use App\Models\ExpiryRecord;
use App\Models\Ingredient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Module 2: Monitoring Product Expiration Dates - CRUD, validation and status rules.
 */
class ExpiryRecordTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'ingredient_id' => Ingredient::factory()->create()->id,
            'batch_number' => 'B-3001',
            'quantity' => 4,
            'unit' => 'L',
            'received_date' => today()->subDay()->toDateString(),
            'expiry_date' => today()->addDays(5)->toDateString(),
            'storage_location' => 'Chiller',
            'notes' => 'Keep below 4°C',
        ], $overrides);
    }

    // ---- Security ---------------------------------------------------------

    public function test_guests_cannot_access_expiry_pages(): void
    {
        $record = ExpiryRecord::factory()->create();

        $this->get(route('expiry.index'))->assertRedirect('/login');
        $this->get(route('expiry.show', $record))->assertRedirect('/login');
        $this->post(route('expiry.store'), $this->validData())->assertRedirect('/login');
        $this->delete(route('expiry.destroy', $record))->assertRedirect('/login');
        $this->assertDatabaseCount('expiry_records', 1);
    }

    // ---- Create -----------------------------------------------------------

    public function test_user_can_create_a_record(): void
    {
        $response = $this->actingAs($this->user)->post(route('expiry.store'), $this->validData(['batch_number' => 'b-3001']));

        $response->assertRedirect(route('expiry.index'));
        $response->assertSessionHas('success', 'Record added successfully');
        $this->assertDatabaseHas('expiry_records', [
            'batch_number' => 'B-3001', // normalised to upper case
            'inventory_status' => 'active',
            'created_by' => $this->user->id,
        ]);
    }

    public function test_create_shows_the_validation_errors_from_the_design(): void
    {
        ExpiryRecord::factory()->create(['batch_number' => 'B-2175']);

        $response = $this->actingAs($this->user)->post(route('expiry.store'), $this->validData([
            'batch_number' => 'B-2175',
            'quantity' => 0,
            'received_date' => today()->subDays(2)->toDateString(),
            'expiry_date' => today()->subDays(5)->toDateString(),
        ]));

        $response->assertSessionHasErrors([
            'batch_number' => 'Batch number already exists.',
            'quantity' => 'Quantity must be greater than 0.',
            'expiry_date' => 'Expiry date cannot be earlier than received date.',
        ]);
        $this->assertDatabaseCount('expiry_records', 1);
    }

    public function test_required_fields_and_allowed_values_are_validated(): void
    {
        $response = $this->actingAs($this->user)->post(route('expiry.store'), [
            'unit' => 'bucket',
            'storage_location' => 'Roof',
            'received_date' => today()->addDay()->toDateString(),
        ]);

        $response->assertSessionHasErrors(['ingredient_id', 'batch_number', 'quantity', 'unit', 'expiry_date', 'storage_location', 'received_date']);
    }

    // ---- Read -------------------------------------------------------------

    public function test_list_shows_records_and_summary_counts(): void
    {
        ExpiryRecord::factory()->expiresIn(-3)->create(['batch_number' => 'B-EXP']);
        ExpiryRecord::factory()->expiresIn(2)->create(['batch_number' => 'B-SOON']);
        ExpiryRecord::factory()->expiresIn(60)->count(2)->create();

        $response = $this->actingAs($this->user)->get(route('expiry.index'));

        $response->assertOk()
            ->assertSee('B-EXP')->assertSee('B-SOON')
            ->assertViewHas('stats', ['total' => 4, 'expiring' => 1, 'expired' => 1, 'safe' => 2]);
    }

    public function test_list_can_be_filtered_by_status_and_searched(): void
    {
        ExpiryRecord::factory()->expiresIn(-1)->create(['batch_number' => 'B-OLD']);
        ExpiryRecord::factory()->expiresIn(30)->create(['batch_number' => 'B-NEW']);
        $milk = Ingredient::factory()->create(['name' => 'Fresh Milk']);
        ExpiryRecord::factory()->expiresIn(30)->create(['batch_number' => 'B-MILK', 'ingredient_id' => $milk->id]);

        $this->actingAs($this->user)->get(route('expiry.index', ['status' => 'expired']))
            ->assertSee('B-OLD')->assertDontSee('B-NEW');

        $this->actingAs($this->user)->get(route('expiry.index', ['q' => 'milk']))
            ->assertSee('B-MILK')->assertDontSee('B-OLD')->assertDontSee('B-NEW');
    }

    public function test_user_can_view_a_record(): void
    {
        $record = ExpiryRecord::factory()->expiresIn(1)->create(['created_by' => $this->user->id]);

        $this->actingAs($this->user)->get(route('expiry.show', $record))
            ->assertOk()
            ->assertSee($record->batch_number)
            ->assertSee('1 day left')
            ->assertSee('Created by '.$this->user->name);
    }

    // ---- Update -----------------------------------------------------------

    public function test_user_can_update_a_record(): void
    {
        $record = ExpiryRecord::factory()->create(['batch_number' => 'B-4000']);

        $response = $this->actingAs($this->user)->put(route('expiry.update', $record), $this->validData([
            'ingredient_id' => $record->ingredient_id,
            'batch_number' => 'B-4000', // keeping its own batch number is allowed
            'quantity' => 2.5,
            'inventory_status' => 'used',
        ]));

        $response->assertRedirect(route('expiry.show', $record));
        $record->refresh();
        $this->assertSame('2.50', $record->quantity);
        $this->assertSame('used', $record->inventory_status);
        $this->assertSame($this->user->id, $record->updated_by);
    }

    public function test_update_rejects_invalid_inventory_status(): void
    {
        $record = ExpiryRecord::factory()->create();

        $this->actingAs($this->user)
            ->put(route('expiry.update', $record), $this->validData(['inventory_status' => 'stolen']))
            ->assertSessionHasErrors('inventory_status');
    }

    // ---- Delete -----------------------------------------------------------

    public function test_user_can_delete_a_record(): void
    {
        $record = ExpiryRecord::factory()->create();

        $this->actingAs($this->user)->delete(route('expiry.destroy', $record))
            ->assertRedirect(route('expiry.index'))
            ->assertSessionHas('success', 'Record deleted successfully');

        $this->assertModelMissing($record);
    }

    // ---- Status rules -----------------------------------------------------

    public function test_expiry_status_is_calculated_from_the_expiry_date(): void
    {
        $cases = [-1 => 'expired', 0 => 'expiring', 7 => 'expiring', 8 => 'safe'];

        foreach ($cases as $days => $expected) {
            $record = ExpiryRecord::factory()->expiresIn($days)->make();
            $this->assertSame($expected, $record->expiryStatus(), "expires in {$days} days");
            $this->assertSame($days, $record->daysLeft());
        }
    }
}
