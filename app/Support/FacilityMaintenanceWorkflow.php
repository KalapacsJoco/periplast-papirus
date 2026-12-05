<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\FacilityMaintenanceOccurrence;
use App\Models\FacilityMaintenancePlan;
use App\Models\User;
use App\Notifications\FacilityMaintenanceNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FacilityMaintenanceWorkflow
{
    public function create(User $actor, array $data, ?int $replacesId = null): FacilityMaintenancePlan
    {
        $this->requireCoordinator($actor);

        return DB::transaction(function () use ($actor, $data, $replacesId): FacilityMaintenancePlan {
            if ($replacesId !== null) {
                $previous = FacilityMaintenancePlan::query()->lockForUpdate()->findOrFail($replacesId);
                abort_unless($previous->active, 422);
                $this->generateForLockedPlan($previous);
                $previous->update(['active' => false]);
            }

            $plan = FacilityMaintenancePlan::create([
                'title' => $data['title'],
                'description' => $data['description'] ?: null,
                'frequency' => $data['frequency'],
                'first_due_date' => $data['first_due_date'],
                'next_due_date' => $data['first_due_date'],
                'assignee_ids' => $data['assignee_ids'],
                'created_by' => $actor->id,
            ]);
            $this->generateForLockedPlan($plan);

            return $plan;
        }, 5);
    }

    public function deactivate(User $actor, int $planId): void
    {
        $this->requireCoordinator($actor);
        DB::transaction(function () use ($planId): void {
            $plan = FacilityMaintenancePlan::query()->lockForUpdate()->findOrFail($planId);
            abort_unless($plan->active, 422);
            $this->generateForLockedPlan($plan);
            $plan->update(['active' => false]);
        }, 5);
    }

    public function generateDue(): void
    {
        FacilityMaintenancePlan::query()->where('active', true)
            ->whereDate('next_due_date', '<=', $this->today())
            ->eachById(function (FacilityMaintenancePlan $plan): void {
                DB::transaction(function () use ($plan): void {
                    $locked = FacilityMaintenancePlan::query()->lockForUpdate()->findOrFail($plan->id);
                    if ($locked->active) {
                        $this->generateForLockedPlan($locked);
                    }
                }, 5);
            });
    }

    public function start(User $actor, int $occurrenceId): void
    {
        DB::transaction(function () use ($actor, $occurrenceId): void {
            $occurrence = FacilityMaintenanceOccurrence::query()->lockForUpdate()->findOrFail($occurrenceId);
            abort_unless($occurrence->assignee_id === $actor->id, 403);
            abort_unless($occurrence->status === 'pending', 422);
            $occurrence->update(['status' => 'in_progress', 'started_at' => now()]);
        }, 5);
    }

    public function finish(User $actor, int $occurrenceId, ?string $note): void
    {
        DB::transaction(function () use ($actor, $occurrenceId, $note): void {
            $occurrence = FacilityMaintenanceOccurrence::query()->lockForUpdate()->findOrFail($occurrenceId);
            abort_unless($occurrence->assignee_id === $actor->id, 403);
            abort_unless($occurrence->status === 'in_progress', 422);
            $occurrence->update(['status' => 'completed', 'completed_at' => now(), 'completion_note' => $note]);
        }, 5);
    }

    private function generateForLockedPlan(FacilityMaintenancePlan $plan): void
    {
        while ($plan->next_due_date !== null && $plan->next_due_date->toDateString() <= $this->today()->toDateString()) {
            $ids = $plan->assignee_ids;
            $assignee = User::query()->findOrFail($ids[$plan->next_assignee_index % count($ids)]);
            $due = $plan->next_due_date->copy();
            $occurrence = $plan->occurrences()->create([
                'title' => $plan->title,
                'description' => $plan->description,
                'due_date' => $due,
                'assignee_id' => $assignee->id,
                'assignee_name' => $assignee->name,
            ]);
            $assignee->notify(new FacilityMaintenanceNotification($occurrence));

            $plan->next_assignee_index++;
            $plan->next_due_date = $this->nextDueDate($plan, $due);
            $plan->save();
        }
    }

    private function nextDueDate(FacilityMaintenancePlan $plan, Carbon $due): ?Carbon
    {
        if ($plan->frequency === 'once') {
            return null;
        }
        if ($plan->frequency === 'weekly') {
            return $due->addWeek();
        }

        $months = match ($plan->frequency) {
            'monthly' => 1,
            'semiannual' => 6,
            'annual' => 12,
        };
        $next = $due->startOfMonth()->addMonths($months);

        return $next->day(min($plan->first_due_date->day, $next->daysInMonth));
    }

    private function today(): Carbon
    {
        return Carbon::today(config('app.display_timezone'));
    }

    private function requireCoordinator(User $actor): void
    {
        abort_unless(in_array($actor->role, [Role::Coordinator, Role::Admin, Role::Manager], true), 403);
    }
}
