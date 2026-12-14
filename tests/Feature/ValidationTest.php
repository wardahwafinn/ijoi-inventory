<?php

namespace Tests\Feature;

use App\Models\ExpiryAuditLog;
use App\Models\ExpiryRecord;
use App\Models\Ingredient;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Chapter 5.0 Testing and Validation: TC-11 to TC-20.
 * (TC-01 to TC-10 are in ExpiryRecordTest.)
 * Run with: php artisan test --filter=ValidationTest
 */
class ValidationTest extends TestCase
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
            'batch_number' => 'B-5001',
            'quantity' => 4,
            'unit' => 'L',
            'received_date' => today()->toDateString(),
            'expiry_date' => today()->addDays(10)->toDateString(),
            'storage_location' => 'Chiller',
        ], $overrides);
    }

    private function rawRow(array $overrides = []): array
    {
        return array_merge([
            'ingredient_id' => Ingredient::factory()->create()->id,
            'batch_number' => 'B-RAW',
            'quantity' => 1,
            'unit' => 'kg',
            'received_date' => '2026-12-13',
            'expiry_date' => '2026-12-20',
            'storage_location' => 'Chiller',
            'inventory_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);
    }

    // ---- Functional suitability -----------------------------------------

    /** TC-11 (FS-2, T4): the database itself refuses an expiry date before the received date. */
    public function test_tc11_database_refuses_expiry_before_received_date(): void
    {
        $this->expectException(QueryException::class);

        DB::table('expiry_records')->insert($this->rawRow(['expiry_date' => '2026-12-10']));
    }

    /** TC-11 (FS-2, T4): the database itself refuses an empty expiry date. */
    public function test_tc11_database_refuses_empty_expiry_date(): void
    {
        $this->expectException(QueryException::class);

        DB::table('expiry_records')->insert($this->rawRow(['batch_number' => 'B-RAW2', 'expiry_date' => null]));
    }

    /** TC-12 (FS-3, T5): status moves to Near Expiry on the next day, with no edit. */
    public function test_tc12_status_moves_with_the_calendar_without_any_edit(): void
    {
        $record = ExpiryRecord::factory()->expiresIn(4)->create(['batch_number' => 'B-CAL']);
        $this->assertSame('Fresh', $record->expiryStatusLabel());
        $updatedAt = $record->updated_at->toDateTimeString();

        $this->travel(1)->days();

        $this->actingAs($this->staff)->get(route('expiry.index', ['status' => 'near_expiry']))
            ->assertOk()->assertSee('B-CAL');
        $record->refresh();
        $this->assertSame('Near Expiry', $record->expiryStatusLabel());
        $this->assertSame($updatedAt, $record->updated_at->toDateTimeString());
        $this->assertDatabaseCount('expiry_audit_logs', 0);
    }

    /** TC-13 (FS-3, T6): "today" changes at Malaysian midnight, not UTC midnight. */
    public function test_tc13_new_day_starts_at_malaysian_midnight(): void
    {
        $this->assertSame('Asia/Kuala_Lumpur', config('app.timezone'));

        $record = ExpiryRecord::factory()->create([
            'received_date' => '2026-12-10',
            'expiry_date' => '2026-12-14',
        ]);

        // 12:30 a.m. on 15 Dec in Malaysia = 4:30 p.m. on 14 Dec UTC.
        $this->travelTo(Carbon::parse('2026-12-14 16:30:00', 'UTC'));

        $this->assertSame('2026-12-15', today()->toDateString());
        $this->assertSame('Expired', $record->fresh()->expiryStatusLabel());
    }

    // ---- Usability ------------------------------------------------------

    /** TC-14 (US-2, T9): received date defaults to today; the expiry picker cannot go before it. */
    public function test_tc14_date_pickers_prevent_wrong_dates(): void
    {
        $today = today()->toDateString();

        $this->actingAs($this->staff)->get(route('expiry.create'))
            ->assertOk()
            ->assertSee('id="received_date"', false)
            ->assertSee('value="'.$today.'"', false)
            ->assertSee('max="'.$today.'"', false)
            ->assertSee('id="expiry_date"', false)
            ->assertSee('min="'.$today.'"', false);
    }

    /** TC-15 (US-2, T10): message under the expiry field; everything typed is kept. */
    public function test_tc15_missing_expiry_date_shows_message_and_keeps_input(): void
    {
        $response = $this->actingAs($this->staff)
            ->from(route('expiry.create'))
            ->followingRedirects()
            ->post(route('expiry.store'), $this->validData([
                'batch_number' => 'B-KEEP',
                'quantity' => 7,
                'expiry_date' => '',
            ]));

        $response->assertOk()
            ->assertSee('Enter an expiry date.')
            ->assertSee('value="B-KEEP"', false)
            ->assertSee('value="7"', false);
        $this->assertDatabaseCount('expiry_records', 0);
    }

    /** TC-16 (US-3, T11 and T12): same status chip, with its word, on the list and the batch page. */
    public function test_tc16_status_label_is_the_same_on_every_screen(): void
    {
        $record = ExpiryRecord::factory()->expiresIn(2)->create(['batch_number' => 'B-CHIP']);
        $chip = 'bg-warning-bg text-warning-fg';

        foreach ([route('expiry.index'), route('expiry.show', $record)] as $url) {
            $this->actingAs($this->staff)->get($url)
                ->assertOk()
                ->assertSee($chip, false)
                ->assertSee('Near Expiry');
        }
    }

    // ---- Security -------------------------------------------------------

    /** TC-17 (SE-1, T13): a logged-out visitor is sent to the login page. */
    public function test_tc17_logged_out_user_is_sent_to_login(): void
    {
        ExpiryRecord::factory()->create(['batch_number' => 'B-HIDDEN']);

        $this->get(route('expiry.index'))->assertRedirect('/login');
        $this->followingRedirects()->get(route('expiry.index'))->assertDontSee('B-HIDDEN');
    }

    /** TC-18 (SE-2, T16): if the audit log cannot be written, the change is rolled back. */
    public function test_tc18_change_is_rolled_back_when_the_log_fails(): void
    {
        $record = ExpiryRecord::factory()->create(['batch_number' => 'B-ROLL']);
        ExpiryAuditLog::creating(fn () => throw new \RuntimeException('Audit log unavailable'));

        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->manager)->put(route('expiry.update', $record), $this->validData([
                'ingredient_id' => $record->ingredient_id,
                'batch_number' => 'B-ROLL',
                'received_date' => $record->received_date->toDateString(),
                'expiry_date' => $record->expiry_date->toDateString(),
                'inventory_status' => 'discarded',
            ]));
            $this->fail('The update should have failed.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Audit log unavailable', $e->getMessage());
        }

        $this->assertSame('active', $record->fresh()->inventory_status);
        $this->assertDatabaseCount('expiry_audit_logs', 0);
    }

    /** TC-19 (SE-3, T17): staff typing the edit link directly are refused; nothing changes. */
    public function test_tc19_staff_typing_the_edit_link_are_refused(): void
    {
        $record = ExpiryRecord::factory()->create(['quantity' => 4]);

        $this->actingAs($this->staff)->get('/expiry/'.$record->id.'/edit')->assertForbidden();
        $this->actingAs($this->staff)->delete('/expiry/'.$record->id)->assertForbidden();

        $this->assertModelExists($record);
        $this->assertSame('4.00', $record->fresh()->quantity);
    }

    /** TC-20 (SE-3, T18): staff pages hold no edit or delete links and no database secrets. */
    public function test_tc20_staff_pages_expose_no_edit_links_or_secrets(): void
    {
        config(['database.connections.pgsql.password' => 'supabase-secret-for-test']);
        $record = ExpiryRecord::factory()->create();

        foreach ([route('expiry.index'), route('expiry.show', $record)] as $url) {
            $this->actingAs($this->staff)->get($url)
                ->assertOk()
                ->assertDontSee(route('expiry.edit', $record))
                ->assertDontSee('Delete</button>', false)
                ->assertDontSee('supabase-secret-for-test')
                ->assertDontSee('pooler.supabase.com');
        }
    }
}
