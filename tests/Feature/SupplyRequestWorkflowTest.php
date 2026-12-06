<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Machine;
use App\Models\Mould;
use App\Models\SupplyRequest;
use App\Models\User;
use App\Notifications\ManagerRequestForwardedNotification;
use App\Notifications\SupplyRequestNotification;
use App\Support\ManagerRequestMailer;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SupplyRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'smtp', 'papirus.manager_email' => 'varga_zselyke@yahoo.com']);
    }

    public function test_supply_requests_are_saved_and_warn_when_manager_email_fails(): void
    {
        Notification::fake();
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $manager = User::factory()->create(['role' => Role::Manager]);
        $operator = User::factory()->create(['role' => Role::Operator]);
        $transactionLevel = \Illuminate\Support\Facades\DB::transactionLevel();
        $this->mock(ManagerRequestMailer::class)
            ->shouldReceive('send')->twice()
            ->andReturnUsing(function () use ($transactionLevel): bool {
                $this->assertSame($transactionLevel, \Illuminate\Support\Facades\DB::transactionLevel());

                return false;
            });

        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->call('openSupplyRequestForm')
            ->set('supplyDescription', 'Coordinator part')->set('supplyPurpose', 'plant')->set('supplyQuantity', 1)
            ->call('saveSupplyRequest')->assertHasNoErrors()
            ->assertSee('az e-mail küldése nem sikerült');
        $created = SupplyRequest::where('description', 'Coordinator part')->firstOrFail();
        $this->assertSame('manager_review', $created->status);

        $this->create($operator, 'Operator part');
        $forwarded = SupplyRequest::where('description', 'Operator part')->firstOrFail();
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->call('editSupplyRequest', $forwarded->id)
            ->call('saveSupplyRequest')->assertHasNoErrors()
            ->assertSee('az e-mail küldése nem sikerült');
        $this->assertSame('manager_review', $forwarded->fresh()->status);
        $this->assertSame(['created', 'forwarded'], $forwarded->events()->orderBy('id')->pluck('action')->all());
        Notification::assertSentTo($manager, SupplyRequestNotification::class, 2);
    }

    public function test_report_is_reviewed_edited_approved_and_purchased(): void
    {
        Storage::fake('local');
        Notification::fake();
        $operator = User::factory()->create(['role' => Role::Operator]);
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $manager = User::factory()->create(['role' => Role::Manager]);
        $purchaser = User::factory()->create(['role' => Role::Purchaser]);

        Livewire::actingAs($operator)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->call('openSupplyRequestForm')
            ->set('supplyDescription', 'New valve')->set('supplyQuantity', 2)->set('supplyPurpose', 'plant')
            ->set('supplyPhotos', [UploadedFile::fake()->image('valve.jpg')])
            ->call('saveSupplyRequest')->assertHasNoErrors();
        $request = SupplyRequest::query()->firstOrFail();
        $this->assertSame('coordinator_review', $request->status);
        $this->assertSame($operator->id, $request->requested_by);
        Storage::disk('local')->assertExists($request->photos()->firstOrFail()->path);
        Notification::assertSentTo($coordinator, SupplyRequestNotification::class, fn ($notification) => $notification->toArray($coordinator)['event'] === 'supply_coordinator_review');
        Livewire::actingAs($purchaser)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->assertDontSee('New valve');
        Livewire::actingAs($manager)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->assertDontSee('New valve');

        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->assertSee('New valve')
            ->call('editSupplyRequest', $request->id)
            ->set('supplyItemNumber', 'VALVE-1')->set('supplyQuantity', 3)
            ->call('saveSupplyRequest')->assertHasNoErrors();
        $this->assertSame('manager_review', $request->fresh()->status);
        Notification::assertSentTo($manager, SupplyRequestNotification::class, fn ($notification) => $notification->toArray($manager)['event'] === 'supply_manager_review');
        Notification::assertSentOnDemand(ManagerRequestForwardedNotification::class, function ($notification, array $channels, $notifiable) use ($operator): bool {
            $message = $notification->toMail($notifiable);
            $lines = implode("\n", $message->introLines);
            $this->assertSame(['mail'], $channels);
            $this->assertSame('varga_zselyke@yahoo.com', $notifiable->routeNotificationFor('mail'));
            $this->assertStringContainsString('Kérte: '.$operator->name, $lines);
            $this->assertStringContainsString('New valve', $lines);
            $this->assertStringContainsString('üzem', mb_strtolower($lines));

            return true;
        });

        Livewire::actingAs($manager)->test('production-dashboard')
            ->call('editSupplyRequest', $request->id)->set('supplyDescription', 'Approved valve')
            ->call('saveSupplyRequest')->assertHasNoErrors();
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame($manager->id, $request->fresh()->approved_by);
        Notification::assertSentTo($purchaser, SupplyRequestNotification::class, fn ($notification) => $notification->toArray($purchaser)['event'] === 'supply_approved');
        Livewire::actingAs($purchaser)->test('production-dashboard')
            ->call('advanceSupplyRequest', $request->id, 'received')->assertStatus(422);
        Livewire::actingAs($purchaser)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->assertSee('Approved valve')->assertSee('VALVE-1')
            ->call('advanceSupplyRequest', $request->id, 'ordered')->assertHasNoErrors()
            ->call('advanceSupplyRequest', $request->id, 'received')->assertHasNoErrors();
        $this->assertSame('received', $request->fresh()->status);
        $this->assertSame(['created', 'forwarded', 'approved', 'ordered', 'received'], $request->events()->orderBy('id')->pluck('action')->all());
        $this->assertSame('New valve', $request->events()->oldest('id')->firstOrFail()->description);
    }

    public function test_manager_can_return_with_reason_and_coordinator_can_resubmit(): void
    {
        Notification::fake();
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $manager = User::factory()->create(['role' => Role::Manager]);
        $this->create($coordinator, 'Cable');
        Notification::assertSentOnDemand(ManagerRequestForwardedNotification::class);
        $request = SupplyRequest::firstOrFail();
        $this->assertSame('manager_review', $request->status);
        Livewire::actingAs($manager)->test('production-dashboard')
            ->call('editSupplyRequest', $request->id)
            ->call('saveSupplyRequest', true)->assertHasErrors(['supplyReturnReason'])
            ->set('supplyReturnReason', 'Specify size')->set('supplyDescription', 'Cable, specify size')
            ->call('saveSupplyRequest', true)->assertHasNoErrors();
        $this->assertSame('coordinator_review', $request->fresh()->status);
        $this->assertSame('Specify size', $request->fresh()->return_reason);
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->assertSee('Specify size')
            ->call('editSupplyRequest', $request->id)->set('supplyDescription', 'Cable 4 mm')
            ->call('saveSupplyRequest')->assertHasNoErrors();
        $this->assertSame('manager_review', $request->fresh()->status);
        $this->assertNull($request->fresh()->return_reason);
        $this->assertSame('Specify size', $request->events()->where('action', 'returned')->firstOrFail()->note);
    }

    public function test_permissions_and_validation_are_enforced_on_server(): void
    {
        Notification::fake();
        $maintenance = User::factory()->create(['role' => Role::Maintenance]);
        $operator = User::factory()->create(['role' => Role::Operator]);
        $otherOperator = User::factory()->create(['role' => Role::Operator]);
        $purchaser = User::factory()->create(['role' => Role::Purchaser]);
        $manager = User::factory()->create(['role' => Role::Manager]);
        $this->create($maintenance, 'Maintenance part');
        $request = SupplyRequest::firstOrFail();
        Livewire::actingAs($otherOperator)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->assertDontSee('Maintenance part');
        Livewire::actingAs($operator)->test('production-dashboard')
            ->set('supplyDescription', 'Bad quantity')->set('supplyQuantity', 0)
            ->call('saveSupplyRequest')->assertHasErrors(['supplyQuantity'])
            ->call('advanceSupplyRequest', $request->id, 'ordered')->assertForbidden();
        Livewire::actingAs($purchaser)->test('production-dashboard')
            ->call('openSupplyRequestForm')->assertForbidden();
        Livewire::actingAs($manager)->test('production-dashboard')
            ->call('advanceSupplyRequest', $request->id, 'ordered')->assertStatus(422);
        $this->assertSame('coordinator_review', $request->fresh()->status);
    }

    public function test_manager_has_dashboard_permissions_but_cannot_access_admin_panel_or_decide_special_permission(): void
    {
        $manager = User::factory()->create(['role' => Role::Manager]);
        $panel = Filament::getPanel('admin');
        $this->assertFalse($manager->canAccessPanel($panel));
        $this->assertTrue($manager->hasPermission(Role::ACTIVATE_ORDER));
        $component = Livewire::actingAs($manager)->test('production-dashboard');
        $this->assertTrue($component->instance()->canViewTab('products'));
        $this->assertFalse($component->instance()->canViewTab('admin_tasks'));
        $component->call('decideSpecialPermission', 1, true)->assertForbidden();
        $this->assertDatabaseCount('special_permission_requests', 0);
    }

    public function test_stale_review_cannot_overwrite_a_forwarded_request(): void
    {
        Notification::fake();
        $operator = User::factory()->create(['role' => Role::Operator]);
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $this->create($operator, 'Original');
        $request = SupplyRequest::firstOrFail();
        $stale = Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('editSupplyRequest', $request->id)->set('supplyDescription', 'Stale edit');
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('editSupplyRequest', $request->id)->set('supplyDescription', 'Forwarded edit')
            ->call('saveSupplyRequest')->assertHasNoErrors();
        $stale->call('saveSupplyRequest')->assertForbidden();
        $this->assertSame('Forwarded edit', $request->fresh()->description);
        $this->assertSame('manager_review', $request->fresh()->status);
    }

    public function test_uploaded_photo_limit_applies_across_reviews(): void
    {
        Storage::fake('local');
        Notification::fake();
        $operator = User::factory()->create(['role' => Role::Operator]);
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $photos = [];
        for ($i = 0; $i < 5; $i++) {
            $photos[] = UploadedFile::fake()->image("photo-$i.jpg");
        }
        Livewire::actingAs($operator)->test('production-dashboard')
            ->call('openSupplyRequestForm')->set('supplyDescription', 'Part')->set('supplyPurpose', 'plant')
            ->set('supplyQuantity', 1)->set('supplyPhotos', $photos)
            ->call('saveSupplyRequest')->assertHasNoErrors();
        $request = SupplyRequest::firstOrFail();
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('editSupplyRequest', $request->id)
            ->set('supplyPhotos', [UploadedFile::fake()->image('extra.jpg')])
            ->call('saveSupplyRequest')->assertHasErrors(['supplyPhotos']);
        $this->assertSame('coordinator_review', $request->fresh()->status);
        $this->assertSame(5, $request->photos()->count());
    }

    public function test_purpose_requires_a_valid_machine_or_mould_and_is_translated(): void
    {
        Notification::fake();
        $operator = User::factory()->create(['role' => Role::Operator]);
        $machine = Machine::create(['name' => 'Press 1', 'type' => 'Test', 'status' => 'active']);
        $mould = Mould::create(['name' => 'Tool 1', 'number' => 'T-1', 'status' => 'active']);
        $form = Livewire::actingAs($operator)->test('production-dashboard')
            ->call('openSupplyRequestForm')->set('supplyDescription', 'Part')->set('supplyQuantity', 1)
            ->call('saveSupplyRequest')->assertHasErrors(['supplyPurpose'])
            ->call('selectLanguage', 'de')
            ->assertSee('Für eine Maschine')->assertSee('Für ein Werkzeug')->assertSee('Für den Betrieb')
            ->set('supplyPurpose', 'machine')->assertSee('Press 1')
            ->call('saveSupplyRequest')->assertHasErrors(['supplyMachineId'])
            ->set('supplyMachineId', 999999)->call('saveSupplyRequest')->assertHasErrors(['supplyMachineId'])
            ->set('supplyMachineId', $machine->id)
            ->set('supplyPurpose', 'mould')->assertSee('Tool 1')->assertSet('supplyMachineId', null)
            ->set('supplyMouldId', $mould->id)->call('saveSupplyRequest')->assertHasNoErrors();
        $request = SupplyRequest::firstOrFail();
        $this->assertSame('mould', $request->purpose_type);
        $this->assertSame($mould->id, $request->mould_id);
        $this->assertNull($request->machine_id);
        $this->assertSame('Tool 1 (T-1)', $request->events()->firstOrFail()->purpose_details);
        $form->call('selectTab', 'supply_requests')->assertSee('Für ein Werkzeug')->assertSee('Tool 1');
    }

    public function test_source_can_be_set_by_coordinator_and_changed_after_approval_by_purchaser_and_admin(): void
    {
        Notification::fake();
        $operator = User::factory()->create(['role' => Role::Operator]);
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $manager = User::factory()->create(['role' => Role::Manager]);
        $purchaser = User::factory()->create(['role' => Role::Purchaser]);
        $admin = User::factory()->create(['role' => Role::Admin]);
        $machine = Machine::create(['name' => 'Press 2', 'type' => 'Test', 'status' => 'active']);
        $mould = Mould::create(['name' => 'Tool 2', 'number' => 'T-2', 'status' => 'active']);

        Livewire::actingAs($operator)->test('production-dashboard')
            ->call('openSupplyRequestForm')->set('supplyDescription', 'Valve')
            ->set('supplyQuantity', 1)->set('supplyPurpose', 'machine')->set('supplyMachineId', $machine->id)
            ->set('supplySource', 'Unauthorized source')->call('saveSupplyRequest')->assertHasNoErrors();
        $request = SupplyRequest::firstOrFail();
        $this->assertNull($request->supplier_source);
        $this->assertSame($machine->id, $request->machine_id);
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('editSupplyRequest', $request->id)->set('supplyPurpose', 'mould')->set('supplyMouldId', $mould->id)
            ->set('supplySource', 'First supplier')
            ->call('saveSupplyRequest')->assertHasNoErrors();
        Livewire::actingAs($manager)->test('production-dashboard')
            ->call('editSupplyRequest', $request->id)->set('supplyPurpose', 'machine')->set('supplyMachineId', $machine->id)
            ->set('supplySource', 'Manager supplier')
            ->call('saveSupplyRequest')->assertHasNoErrors();
        Livewire::actingAs($purchaser)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->assertSee('Press 2')->assertSee('Manager supplier')
            ->call('editSupplySource', $request->id)->set('supplySource', 'Purchaser supplier')
            ->call('saveSupplySource')->assertHasNoErrors();
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('editSupplySource', $request->id)->assertForbidden();
        Livewire::actingAs($admin)->test('production-dashboard')
            ->call('editSupplySource', $request->id)->set('supplySource', 'Admin supplier')
            ->call('saveSupplySource')->assertHasNoErrors();
        $this->assertSame('Admin supplier', $request->fresh()->supplier_source);
        $this->assertSame(['Press 2', 'Tool 2 (T-2)', 'Press 2', 'Press 2', 'Press 2'], $request->events()->orderBy('id')->pluck('purpose_details')->all());
        $this->assertSame(
            [null, 'First supplier', 'Manager supplier', 'Purchaser supplier', 'Admin supplier'],
            $request->events()->orderBy('id')->pluck('supplier_source')->all(),
        );
    }

    public function test_old_requests_remain_visible_and_need_purpose_when_forwarded(): void
    {
        Notification::fake();
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $request = SupplyRequest::create([
            'description' => 'Legacy request', 'quantity' => 1,
            'status' => 'coordinator_review', 'requested_by' => $coordinator->id,
        ]);
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->assertSee('Nincs megadva')
            ->call('editSupplyRequest', $request->id)
            ->call('saveSupplyRequest')->assertHasErrors(['supplyPurpose'])
            ->set('supplyPurpose', 'plant')->call('saveSupplyRequest')->assertHasNoErrors();
        $this->assertSame('plant', $request->fresh()->purpose_type);
        $this->assertSame('manager_review', $request->fresh()->status);
    }

    public function test_request_cards_use_distinct_colors_for_each_stage(): void
    {
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        foreach (['coordinator_review', 'manager_review', 'approved', 'ordered', 'received'] as $status) {
            SupplyRequest::create([
                'description' => $status, 'quantity' => 1, 'purpose_type' => 'plant',
                'status' => $status, 'requested_by' => $coordinator->id,
            ]);
        }
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')
            ->assertSeeHtml('border-amber-300 bg-amber-50')
            ->assertSeeHtml('border-orange-300 bg-orange-50')
            ->assertSeeHtml('border-slate-200 bg-violet-50')
            ->assertSeeHtml('border-blue-300 bg-blue-50')
            ->assertSeeHtml('border-emerald-300 bg-emerald-50');
    }

    private function create(User $user, string $description): void
    {
        Livewire::actingAs($user)->test('production-dashboard')
            ->call('openSupplyRequestForm')->set('supplyDescription', $description)
            ->set('supplyQuantity', 1)->set('supplyPurpose', 'plant')->call('saveSupplyRequest')->assertHasNoErrors();
    }
}
