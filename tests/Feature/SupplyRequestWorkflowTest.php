<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\SupplyRequest;
use App\Models\User;
use App\Notifications\SupplyRequestNotification;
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
            ->set('supplyDescription', 'New valve')->set('supplyQuantity', 2)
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
            ->call('openSupplyRequestForm')->set('supplyDescription', 'Part')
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

    private function create(User $user, string $description): void
    {
        Livewire::actingAs($user)->test('production-dashboard')
            ->call('openSupplyRequestForm')->set('supplyDescription', $description)
            ->set('supplyQuantity', 1)->call('saveSupplyRequest')->assertHasNoErrors();
    }
}
