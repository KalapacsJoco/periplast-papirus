<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\FacilityMaintenanceOccurrence;
use App\Models\FacilityMaintenancePlan;
use App\Models\User;
use App\Notifications\FacilityMaintenanceNotification;
use App\Support\FacilityMaintenanceWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class FacilityMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_rotation_creates_every_missed_occurrence_and_notifies_each_assignee(): void
    {
        Notification::fake();
        $this->travelTo(Carbon::parse('2026-01-05 12:00', 'Europe/Budapest'));
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $operator = User::factory()->create(['role' => Role::Operator]);
        $maintenance = User::factory()->create(['role' => Role::Maintenance]);

        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('selectTab', 'maintenance')
            ->assertSee('Üzemi karbantartások')
            ->assertSee('Gép karbantartások')
            ->assertSee('Szerszám karbantartások')
            ->call('openMaintenanceForm')
            ->set('maintenanceTitle', 'Clean filter')
            ->set('maintenanceDescription', 'Clean the Y filter')
            ->set('maintenanceFrequency', 'weekly')
            ->set('maintenanceFirstDueDate', '2026-01-05')
            ->set('maintenanceAssignment', 'rotation')
            ->set('maintenanceAssigneeCandidate', (string) $operator->id)->call('addMaintenanceAssignee')
            ->set('maintenanceAssigneeCandidate', (string) $coordinator->id)->call('addMaintenanceAssignee')
            ->set('maintenanceAssigneeCandidate', (string) $maintenance->id)->call('addMaintenanceAssignee')
            ->call('moveMaintenanceAssignee', 2, -1)
            ->call('saveMaintenancePlan')->assertHasNoErrors()
            ->assertSee('Clean filter');

        $plan = FacilityMaintenancePlan::query()->firstOrFail();
        $this->assertSame([$operator->id, $maintenance->id, $coordinator->id], $plan->assignee_ids);
        $this->travelTo(Carbon::parse('2026-01-26 12:00', 'Europe/Budapest'));
        $this->artisan('maintenance:generate-facility')->assertSuccessful();
        $this->artisan('maintenance:generate-facility')->assertSuccessful();
        $occurrences = $plan->occurrences()->orderBy('due_date')->get();
        $this->assertSame(['2026-01-05', '2026-01-12', '2026-01-19', '2026-01-26'], $occurrences->map(fn ($item) => $item->due_date->format('Y-m-d'))->all());
        $this->assertSame([$operator->id, $maintenance->id, $coordinator->id, $operator->id], $occurrences->pluck('assignee_id')->all());
        $this->assertSame('2026-02-02', $plan->fresh()->next_due_date->format('Y-m-d'));
        Notification::assertSentToTimes($operator, FacilityMaintenanceNotification::class, 2);
        Notification::assertSentToTimes($maintenance, FacilityMaintenanceNotification::class, 1);
        Notification::assertSentToTimes($coordinator, FacilityMaintenanceNotification::class, 1);
    }

    public function test_calendar_frequencies_keep_the_original_day_after_short_months(): void
    {
        Notification::fake();
        $this->travelTo(Carbon::parse('2024-01-31 12:00', 'Europe/Budapest'));
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $workflow = app(FacilityMaintenanceWorkflow::class);
        $plan = $workflow->create($coordinator, [
            'title' => 'Monthly', 'description' => '', 'frequency' => 'monthly',
            'first_due_date' => '2024-01-31', 'assignee_ids' => [$coordinator->id],
        ]);
        $this->travelTo(Carbon::parse('2024-04-30 12:00', 'Europe/Budapest'));
        $workflow->generateDue();
        $this->assertSame(['2024-01-31', '2024-02-29', '2024-03-31', '2024-04-30'], $plan->occurrences()->orderBy('due_date')->get()->map(fn ($item) => $item->due_date->format('Y-m-d'))->all());
        $this->assertSame('2024-05-31', $plan->fresh()->next_due_date->format('Y-m-d'));
    }

    public function test_half_yearly_and_yearly_schedules_preserve_calendar_anchor(): void
    {
        Notification::fake();
        $this->travelTo(Carbon::parse('2024-02-29 12:00', 'Europe/Budapest'));
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $workflow = app(FacilityMaintenanceWorkflow::class);
        $data = ['title' => 'Inspection', 'description' => '', 'first_due_date' => '2024-02-29', 'assignee_ids' => [$coordinator->id]];
        $halfYear = $workflow->create($coordinator, $data + ['frequency' => 'semiannual']);
        $annual = $workflow->create($coordinator, $data + ['frequency' => 'annual']);

        $this->travelTo(Carbon::parse('2028-02-29 12:00', 'Europe/Budapest'));
        $workflow->generateDue();
        $this->assertSame('2028-08-29', $halfYear->fresh()->next_due_date->format('Y-m-d'));
        $this->assertSame(['2024-02-29', '2025-02-28', '2026-02-28', '2027-02-28', '2028-02-29'], $annual->occurrences()->orderBy('due_date')->get()->map(fn ($item) => $item->due_date->format('Y-m-d'))->all());
    }

    public function test_plan_validation_rejects_invalid_assignees_and_rotation(): void
    {
        Notification::fake();
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $programmer = User::factory()->create(['role' => Role::Programmer]);
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('openMaintenanceForm')
            ->set('maintenanceTitle', 'Task')
            ->set('maintenanceAssignment', 'rotation')
            ->set('maintenanceAssigneeIds', [$coordinator->id])
            ->call('saveMaintenancePlan')->assertHasErrors(['maintenanceAssigneeIds'])
            ->set('maintenanceAssigneeIds', [$coordinator->id, $programmer->id])
            ->call('saveMaintenancePlan')->assertHasErrors(['maintenanceAssigneeIds.1']);
        $this->assertSame(0, FacilityMaintenancePlan::count());
    }

    public function test_assignee_starts_and_finishes_and_other_users_cannot_modify_the_task(): void
    {
        Notification::fake();
        $this->travelTo(Carbon::parse('2026-01-05 12:00', 'Europe/Budapest'));
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $operator = User::factory()->create(['role' => Role::Operator]);
        $other = User::factory()->create(['role' => Role::Operator]);
        $plan = app(FacilityMaintenanceWorkflow::class)->create($coordinator, [
            'title' => 'Inspect', 'description' => '', 'frequency' => 'once',
            'first_due_date' => '2026-01-05', 'assignee_ids' => [$operator->id],
        ]);
        $occurrence = $plan->occurrences()->firstOrFail();
        Livewire::actingAs($other)->test('production-dashboard')
            ->call('startFacilityMaintenance', $occurrence->id)->assertForbidden();
        Livewire::actingAs($operator)->test('production-dashboard')
            ->call('startFacilityMaintenance', $occurrence->id)->assertHasNoErrors()
            ->set("maintenanceCompletionNotes.$occurrence->id", 'Filter cleaned')
            ->call('finishFacilityMaintenance', $occurrence->id)->assertHasNoErrors();
        $this->assertSame('completed', $occurrence->fresh()->status);
        $this->assertNotNull($occurrence->fresh()->started_at);
        $this->assertNotNull($occurrence->fresh()->completed_at);
        $this->assertSame('Filter cleaned', $occurrence->fresh()->completion_note);
        $this->assertNull($plan->fresh()->next_due_date);
        $this->assertSame(1, FacilityMaintenanceOccurrence::count());
    }

    public function test_edit_and_delete_preserve_existing_tasks_and_require_authorization(): void
    {
        Notification::fake();
        $this->travelTo(Carbon::parse('2026-01-05 12:00', 'Europe/Budapest'));
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $operator = User::factory()->create(['role' => Role::Operator]);
        $workflow = app(FacilityMaintenanceWorkflow::class);
        $plan = $workflow->create($coordinator, [
            'title' => 'Original', 'description' => 'Original description', 'frequency' => 'weekly',
            'first_due_date' => '2026-01-05', 'assignee_ids' => [$operator->id],
        ]);

        Livewire::actingAs($operator)->test('production-dashboard')->call('openMaintenanceForm', $plan->id)->assertForbidden();
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('openMaintenanceForm', $plan->id)
            ->set('maintenanceTitle', 'Revised')
            ->set('maintenanceFirstDueDate', '2026-01-06')
            ->call('saveMaintenancePlan')->assertHasNoErrors();
        $newPlan = FacilityMaintenancePlan::query()->where('active', true)->firstOrFail();
        $this->assertFalse($plan->fresh()->active);
        $this->assertSame('Original', $plan->occurrences()->firstOrFail()->title);
        $this->travelTo(Carbon::parse('2026-01-06 12:00', 'Europe/Budapest'));
        $workflow->generateDue();
        $this->assertSame('Revised', $newPlan->occurrences()->firstOrFail()->title);
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('deactivateMaintenancePlan', $newPlan->id)->assertHasNoErrors();
        $this->travelTo(Carbon::parse('2026-02-01 12:00', 'Europe/Budapest'));
        $workflow->generateDue();
        $this->assertSame(2, FacilityMaintenanceOccurrence::count());
    }
}
