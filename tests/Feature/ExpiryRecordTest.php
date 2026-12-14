<?php

namespace Tests\Feature;

use App\Models\ExpiryAuditLog;
use App\Models\ExpiryRecord;
use App\Models\Ingredient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Module 2: Monitoring Product Expiration Dates - CRUD, validation, status rules and security.
 * Test names starting with tc01..tc10 match the test cases in the SQAP slides.
 */
class ExpiryRecordTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = User::factory()->manager()->create();
        $this->staff = User::factory()->create();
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

    /** Adds a batch through the Add Batch form and returns the saved record. */
    private function addBatchExpiringIn(int $days): ExpiryRecord
    {
        $this->actingAs($this->staff)->post(route('expiry.store'), $this->validData([
            'batch_number' => 'B-TC'.($days + 100),
            'received_date' => today()->addDays(min($days, 0) - 1)->toDateString(),
            'expiry_date' => today()->addDays($days)->toDateString(),
        ]))->assertSessionHasNoErrors();

        return ExpiryRecord::where('batch_number', 'B-TC'.($days + 100))->firstOrFail();
    }

    // ---- Quality 1: Functional correctness (boundary value analysis) ------

    public function test_tc01_expiry_30_days_ahead_is_fresh(): void
    {
        $this->assertSame('Fresh', $this->addBatchExpiringIn(30)->expiryStatusLabel());
    }

    public function test_tc02_expiry_today_is_near_expiry(): void
    {
        $this->assertSame('Near Expiry', $this->addBatchExpiringIn(0)->expiryStatusLabel());
    }

    public function test_tc03_expiry_today_plus_3_is_near_expiry(): void
    {
        $this->assertSame('Near Expiry', $this->addBatchExpiringIn(3)->expiryStatusLabel());
    }

    public function test_tc04_expiry_today_plus_4_is_fresh(): void
    {
        $this->assertSame('Fresh', $this->addBatchExpiringIn(4)->expiryStatusLabel());
    }

    public function test_tc05_expiry_yesterday_is_expired(): void
    {
        $this->assertSame('Expired', $this->addBatchExpiringIn(-1)->expiryStatusLabel());
    }

    public function test_tc06_expiry_before_received_date_is_rejected(): void
    {
        $this->actingAs($this->staff)->post(route('expiry.store'), $this->validData([
            'received_date' => today()->subDays(2)->toDateString(),
            'expiry_date' => today()->subDays(3)->toDateString(),
        ]))->assertSessionHasErrors(['expiry_date' => 'Expiry date cannot be earlier than received date.']);

        $this->assertDatabaseCount('expiry_records', 0);
    }

    public function test_tc07_empty_expiry_date_is_rejected(): void
    {
        $this->actingAs($this->staff)->post(route('expiry.store'), $this->validData(['expiry_date' => '']))
            ->assertSessionHasErrors('expiry_date');

        $this->assertDatabaseCount('expiry_records', 0);
    }

    public function test_status_is_recalculated_when_the_expiry_date_is_edited(): void
    {
        $record = ExpiryRecord::factory()->expiresIn(30)->create();
        $this->assertSame('Fresh', $record->expiryStatusLabel());

        $this->actingAs($this->manager)->put(route('expiry.update', $record), $this->validData([
            'ingredient_id' => $record->ingredient_id,
            'batch_number' => $record->batch_number,
            'expiry_date' => today()->addDays(2)->toDateString(),
            'inventory_status' => 'active',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Near Expiry', $record->fresh()->expiryStatusLabel());
    }

    public function test_status_boundaries_match_the_rule(): void
    {
        $cases = [-1 => 'expired', 0 => 'near_expiry', 3 => 'near_expiry', 4 => 'fresh', 30 => 'fresh'];

        foreach ($cases as $days => $expected) {
            $record = ExpiryRecord::factory()->expiresIn($days)->make();
            $this->assertSame($expected, $record->expiryStatus(), "expires in {$days} days");
            $this->assertSame($days, $record->daysLeft());
        }
    }

    // ---- Quality 2: Operability -------------------------------------------

    public function test_tc08_near_expiry_filter_shows_only_those_items_soonest_first(): void
    {
        ExpiryRecord::factory()->expiresIn(3)->create(['batch_number' => 'B-IN3']);
        ExpiryRecord::factory()->expiresIn(0)->create(['batch_number' => 'B-TODAY']);
        ExpiryRecord::factory()->expiresIn(-1)->create(['batch_number' => 'B-EXPIRED']);
        ExpiryRecord::factory()->expiresIn(4)->create(['batch_number' => 'B-FRESH']);

        $response = $this->actingAs($this->staff)->get(route('expiry.index', ['status' => 'near_expiry']));

        $response->assertOk()->assertDontSee('B-EXPIRED')->assertDontSee('B-FRESH');
        $this->assertSame(['B-TODAY', 'B-IN3'], $response->viewData('records')->pluck('batch_number')->all());
    }

    public function test_list_shows_soonest_expiry_first_with_summary_counts(): void
    {
        ExpiryRecord::factory()->expiresIn(60)->create(['batch_number' => 'B-LATE']);
        ExpiryRecord::factory()->expiresIn(-3)->create(['batch_number' => 'B-EXP']);
        ExpiryRecord::factory()->expiresIn(2)->create(['batch_number' => 'B-SOON']);
        ExpiryRecord::factory()->expiresIn(30)->create(['batch_number' => 'B-MID']);

        $response = $this->actingAs($this->staff)->get(route('expiry.index'));

        $response->assertOk()
            ->assertSeeInOrder(['B-EXP', 'B-SOON', 'B-MID', 'B-LATE'])
            ->assertViewHas('stats', ['total' => 4, 'near_expiry' => 1, 'expired' => 1, 'fresh' => 2]);
    }

    public function test_list_can_be_searched(): void
    {
        ExpiryRecord::factory()->expiresIn(30)->create(['batch_number' => 'B-NEW']);
        $milk = Ingredient::factory()->create(['name' => 'Fresh Milk']);
        ExpiryRecord::factory()->expiresIn(30)->create(['batch_number' => 'B-MILK', 'ingredient_id' => $milk->id]);

        $this->actingAs($this->staff)->get(route('expiry.index', ['q' => 'milk']))
            ->assertSee('B-MILK')->assertDontSee('B-NEW');
    }

    public function test_form_errors_name_the_field_to_fix(): void
    {
        ExpiryRecord::factory()->create(['batch_number' => 'B-2175']);

        $response = $this->actingAs($this->staff)->post(route('expiry.store'), $this->validData([
            'batch_number' => 'B-2175',
            'quantity' => 0,
            'unit' => 'bucket',
            'storage_location' => '',
        ]));

        $response->assertSessionHasErrors([
            'batch_number' => 'Batch number already exists.',
            'quantity' => 'Quantity must be greater than 0.',
            'unit' => 'The selected unit is invalid.',
            'storage_location' => 'The storage location field is required.',
        ]);
    }

    // ---- Create and read (any logged-in user) -----------------------------

    public function test_guests_cannot_access_expiry_pages(): void
    {
        $record = ExpiryRecord::factory()->create();

        $this->get(route('expiry.index'))->assertRedirect('/login');
        $this->get(route('expiry.show', $record))->assertRedirect('/login');
        $this->post(route('expiry.store'), $this->validData())->assertRedirect('/login');
        $this->delete(route('expiry.destroy', $record))->assertRedirect('/login');
        $this->assertDatabaseCount('expiry_records', 1);
    }

    public function test_staff_can_add_a_batch_and_it_is_logged(): void
    {
        $response = $this->actingAs($this->staff)->post(route('expiry.store'), $this->validData(['batch_number' => 'b-3001']));

        $response->assertRedirect(route('expiry.index'));
        $response->assertSessionHas('success', 'Record added successfully');
        $record = ExpiryRecord::where('batch_number', 'B-3001')->firstOrFail(); // normalised to upper case
        $this->assertSame('active', $record->inventory_status);
        $this->assertSame($this->staff->id, $record->created_by);
        $this->assertDatabaseHas('expiry_audit_logs', ['expiry_record_id' => $record->id, 'user_id' => $this->staff->id, 'action' => 'created']);
    }

    public function test_user_can_view_a_record_with_its_history(): void
    {
        $record = ExpiryRecord::factory()->expiresIn(1)->create(['created_by' => $this->staff->id]);
        ExpiryAuditLog::write('created', $record, $this->staff);

        $this->actingAs($this->staff)->get(route('expiry.show', $record))
            ->assertOk()
            ->assertSee($record->batch_number)
            ->assertSee('1 day left')
            ->assertSee('Created by '.$this->staff->name)
            ->assertSee('History');
    }

    // ---- Quality 3: Integrity and accountability --------------------------

    public function test_tc09_staff_cannot_delete_and_the_record_is_unchanged(): void
    {
        $record = ExpiryRecord::factory()->create();

        $this->actingAs($this->staff)->delete(route('expiry.destroy', $record))->assertForbidden();

        $this->assertModelExists($record);
        $this->assertDatabaseCount('expiry_audit_logs', 0);
    }

    public function test_staff_cannot_edit_even_if_they_find_the_page(): void
    {
        $record = ExpiryRecord::factory()->create(['quantity' => 4]);

        $this->actingAs($this->staff)->get(route('expiry.edit', $record))->assertForbidden();
        $this->actingAs($this->staff)->put(route('expiry.update', $record), $this->validData([
            'ingredient_id' => $record->ingredient_id,
            'batch_number' => $record->batch_number,
            'quantity' => 1,
            'inventory_status' => 'discarded',
        ]))->assertForbidden();

        $record->refresh();
        $this->assertSame('4.00', $record->quantity);
        $this->assertSame('active', $record->inventory_status);
    }

    public function test_staff_do_not_see_edit_delete_or_audit_log_buttons(): void
    {
        $record = ExpiryRecord::factory()->create();

        $this->actingAs($this->staff)->get(route('expiry.index'))
            ->assertDontSee(route('expiry.edit', $record))
            ->assertDontSee('Delete</button>', false)
            ->assertDontSee(route('expiry.audit-log'));
        $this->actingAs($this->staff)->get(route('expiry.show', $record))
            ->assertDontSee(route('expiry.edit', $record));
        $this->actingAs($this->staff)->get(route('expiry.audit-log'))->assertForbidden();
    }

    public function test_manager_sees_edit_delete_and_audit_log_buttons(): void
    {
        $record = ExpiryRecord::factory()->create();

        $this->actingAs($this->manager)->get(route('expiry.index'))
            ->assertSee(route('expiry.edit', $record))
            ->assertSee('Delete</button>', false)
            ->assertSee(route('expiry.audit-log'));
    }

    public function test_tc10_manager_marks_a_batch_discarded_and_it_is_logged_with_user_and_time(): void
    {
        $record = ExpiryRecord::factory()->create(['batch_number' => 'B-4000']);

        $response = $this->actingAs($this->manager)->put(route('expiry.update', $record), $this->validData([
            'ingredient_id' => $record->ingredient_id,
            'batch_number' => 'B-4000',
            'quantity' => $record->quantity,
            'unit' => $record->unit,
            'received_date' => $record->received_date->toDateString(),
            'expiry_date' => $record->expiry_date->toDateString(),
            'storage_location' => $record->storage_location,
            'notes' => $record->notes,
            'inventory_status' => 'discarded',
        ]));

        $response->assertRedirect(route('expiry.show', $record));
        $record->refresh();
        $this->assertSame('discarded', $record->inventory_status);
        $this->assertSame($this->manager->id, $record->updated_by);

        $log = ExpiryAuditLog::sole();
        $this->assertSame('updated', $log->action);
        $this->assertSame($this->manager->id, $log->user_id);
        $this->assertNotNull($log->created_at);
        $this->assertSame(['inventory_status' => ['Active', 'Discarded']], $log->details);

        $this->actingAs($this->manager)->get(route('expiry.audit-log'))
            ->assertOk()
            ->assertSee($this->manager->name)
            ->assertSee('Inventory status: Active → Discarded');
    }

    public function test_manager_delete_is_logged_and_the_entry_survives(): void
    {
        $record = ExpiryRecord::factory()->create(['batch_number' => 'B-5000']);

        $this->actingAs($this->manager)->delete(route('expiry.destroy', $record))
            ->assertRedirect(route('expiry.index'))
            ->assertSessionHas('success', 'Record deleted successfully');

        $this->assertModelMissing($record);
        $this->assertDatabaseHas('expiry_audit_logs', ['batch_number' => 'B-5000', 'user_id' => $this->manager->id, 'action' => 'deleted']);
    }

    public function test_update_rejects_invalid_inventory_status(): void
    {
        $record = ExpiryRecord::factory()->create();

        $this->actingAs($this->manager)
            ->put(route('expiry.update', $record), $this->validData(['inventory_status' => 'stolen']))
            ->assertSessionHasErrors('inventory_status');
    }
}
