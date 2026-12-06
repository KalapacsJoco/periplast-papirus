<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ExternalWorkRequest;
use App\Models\Machine;
use App\Models\User;
use App\Notifications\ExternalWorkRequestNotification;
use App\Notifications\ManagerRequestForwardedNotification;
use App\Support\ManagerRequestMailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class ExternalWorkRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'smtp', 'papirus.manager_email' => 'varga_zselyke@yahoo.com']);
    }

    public function test_forwarding_succeeds_and_warns_when_manager_email_fails(): void
    {
        Notification::fake();
        $operator = User::factory()->create(['role' => Role::Operator]);
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $manager = User::factory()->create(['role' => Role::Manager]);
        $request = ExternalWorkRequest::create([
            'description' => 'Electrical fault', 'asset_type' => 'equipment', 'asset_name' => 'Panel',
            'company' => 'Teleglob', 'status' => 'coordinator_review', 'requested_by' => $operator->id,
        ]);
        $transactionLevel = \Illuminate\Support\Facades\DB::transactionLevel();
        $this->mock(ManagerRequestMailer::class)->shouldReceive('send')->once()
            ->andReturnUsing(function () use ($request, $transactionLevel): bool {
                $this->assertSame($transactionLevel, \Illuminate\Support\Facades\DB::transactionLevel());
                $this->assertSame('manager_review', $request->fresh()->status);

                return false;
            });

        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->call('selectSupplySection', 'external')
            ->call('forwardExternalWorkRequest', $request->id)->assertHasNoErrors()
            ->assertSee('az e-mail küldése nem sikerült');
        $this->assertSame('manager_review', $request->fresh()->status);
        $this->assertSame(['forwarded'], $request->events()->pluck('action')->all());
        Notification::assertSentTo($manager, ExternalWorkRequestNotification::class);
    }

    public function test_external_work_request_is_reviewed_started_and_resolved(): void
    {
        Notification::fake();
        $operator = User::factory()->create(['role' => Role::Operator]);
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $manager = User::factory()->create(['role' => Role::Manager]);
        $machine = Machine::create(['name' => 'Press 1', 'type' => 'Injection', 'status' => 'active']);

        Livewire::actingAs($operator)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->call('selectSupplySection', 'external')
            ->call('openExternalWorkForm')
            ->set('externalWorkAssetType', 'machine')->set('externalWorkMachineId', $machine->id)
            ->set('externalWorkDescription', 'Electrical panel stopped working')
            ->set('externalWorkCompanyChoice', 'other')->set('externalWorkCompany', 'Local Electrician')
            ->call('saveExternalWorkRequest')->assertHasNoErrors();

        $request = ExternalWorkRequest::query()->firstOrFail();
        $this->assertSame('coordinator_review', $request->status);
        $this->assertSame($machine->id, $request->machine_id);
        $this->assertSame('Press 1', $request->asset_name);
        $this->assertSame('Local Electrician', $request->company);
        Notification::assertSentTo($coordinator, ExternalWorkRequestNotification::class, fn ($notification) => $notification->toArray($coordinator)['event'] === 'external_work_coordinator_review');

        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->call('selectSupplySection', 'external')
            ->assertSee('Electrical panel stopped working')
            ->call('forwardExternalWorkRequest', $request->id)->assertHasNoErrors();
        $this->assertSame('manager_review', $request->fresh()->status);
        Notification::assertSentTo($manager, ExternalWorkRequestNotification::class, fn ($notification) => $notification->toArray($manager)['event'] === 'external_work_manager_review');
        Notification::assertSentOnDemand(ManagerRequestForwardedNotification::class, function ($notification, array $channels, $notifiable) use ($operator): bool {
            $message = $notification->toMail($notifiable);
            $lines = implode("\n", $message->introLines);
            $this->assertSame(['mail'], $channels);
            $this->assertSame('varga_zselyke@yahoo.com', $notifiable->routeNotificationFor('mail'));
            $this->assertStringContainsString('Kérte: '.$operator->name, $lines);
            $this->assertStringContainsString('Press 1', $lines);
            $this->assertStringContainsString('Electrical panel stopped working', $lines);
            $this->assertStringContainsString('Local Electrician', $lines);

            return true;
        });

        Livewire::actingAs($manager)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->call('selectSupplySection', 'external')
            ->call('startExternalWorkRequest', $request->id)->assertHasNoErrors();
        $this->assertSame('in_progress', $request->fresh()->status);

        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')->call('selectSupplySection', 'external')
            ->call('openExternalWorkResolution', $request->id)
            ->set('externalWorkResolution', 'Replaced damaged cable')
            ->set('externalWorkDuration', 75)
            ->set('externalWorkVisitDate', '2026-12-05')
            ->call('resolveExternalWorkRequest', $request->id)->assertHasNoErrors();
        $request->refresh();
        $this->assertSame('completed', $request->status);
        $this->assertSame('Replaced damaged cable', $request->resolution);
        $this->assertSame(75, $request->duration_minutes);
        $this->assertSame('2026-12-05', $request->visit_date->toDateString());
        $this->assertSame(['reported', 'forwarded', 'started', 'resolved'], $request->events()->orderBy('id')->pluck('action')->all());
    }

    public function test_external_work_permissions_and_required_resolution_are_enforced(): void
    {
        Notification::fake();
        $operator = User::factory()->create(['role' => Role::Operator]);
        $manager = User::factory()->create(['role' => Role::Manager]);
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);

        Livewire::actingAs($operator)->test('production-dashboard')
            ->call('openExternalWorkForm')
            ->set('externalWorkAssetType', 'peripheral')
            ->set('externalWorkAssetName', 'Compressor')
            ->set('externalWorkDescription', 'Electrical failure')
            ->set('externalWorkCompanyChoice', 'Teleglob')
            ->call('saveExternalWorkRequest')->assertHasNoErrors();
        $request = ExternalWorkRequest::query()->firstOrFail();
        $this->assertSame('Teleglob', $request->company);
        $this->assertNull($request->machine_id);

        Livewire::actingAs($manager)->test('production-dashboard')
            ->call('forwardExternalWorkRequest', $request->id)->assertForbidden();
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('forwardExternalWorkRequest', $request->id)->assertHasNoErrors();
        Livewire::actingAs($manager)->test('production-dashboard')
            ->call('startExternalWorkRequest', $request->id)->assertHasNoErrors();
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('openExternalWorkResolution', $request->id)
            ->set('externalWorkResolution', 'Done')
            ->set('externalWorkDuration', 0)
            ->call('resolveExternalWorkRequest', $request->id)->assertHasErrors(['externalWorkDuration'])
            ->set('externalWorkDuration', 75)
            ->set('externalWorkVisitDate', '')
            ->call('resolveExternalWorkRequest', $request->id)->assertHasErrors(['externalWorkVisitDate']);
        $this->assertSame('in_progress', $request->fresh()->status);
    }

    public function test_completed_work_report_can_be_filtered_by_company_and_visit_date(): void
    {
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $first = ExternalWorkRequest::create([
            'description' => 'Electrical panel failure',
            'asset_type' => 'equipment',
            'asset_name' => 'Electrical panel',
            'company' => 'Teleglob',
            'status' => 'completed',
            'resolution' => 'Replaced fuse',
            'duration_minutes' => 45,
            'visit_date' => '2026-12-01',
        ]);
        $second = ExternalWorkRequest::create([
            'description' => 'Air line leak',
            'asset_type' => 'peripheral',
            'asset_name' => 'Compressor',
            'company' => 'Eurato',
            'status' => 'completed',
            'resolution' => 'Replaced hose',
            'duration_minutes' => 80,
            'visit_date' => '2026-12-05',
        ]);

        $report = Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('selectTab', 'supply_requests')
            ->call('selectSupplySection', 'external');
        $this->assertSame(
            [$second->id, $first->id],
            $report->instance()->externalWorkReportRequests->pluck('id')->all(),
        );
        $report->set('externalWorkReportCompany', 'Teleglob');
        $this->assertSame([$first->id], $report->instance()->externalWorkReportRequests->pluck('id')->all());
        $report->set('externalWorkReportFrom', '2026-12-03');
        $this->assertSame([], $report->instance()->externalWorkReportRequests->pluck('id')->all());
    }
}
