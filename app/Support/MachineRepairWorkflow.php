<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\Machine;
use App\Models\MachineIssue;
use App\Models\Order;
use App\Models\User;
use App\Notifications\MachineRepairNotification;
use Illuminate\Support\Facades\DB;

class MachineRepairWorkflow
{
    public function report(Order $order, ?User $actor, string $description, bool $stop): void
    {
        $this->reportForMachine($order->machine_id, $actor, $description, $stop, $order->id);
    }

    public function reportForMachine(int $machineId, ?User $actor, string $description, bool $stop, ?int $orderId = null): void
    {
        DB::transaction(function () use ($machineId, $actor, $description, $stop, $orderId): void {
            $machine = Machine::query()->lockForUpdate()->findOrFail($machineId);
            $previous = $machine->issues()->whereNotIn('status', ['dismissed', 'completed'])->oldest('id')->first();
            $machine->issues()->create([
                'order_id' => $orderId,
                'reported_by' => $actor?->id,
                'description' => $description,
                'stops_production' => $stop,
                'previous_status' => $previous?->previous_status ?? $machine->status,
                'previous_problem_description' => $previous ? $previous->previous_problem_description : $machine->problem_description,
            ]);
            $this->syncMachine($machine);
            $this->notify($machine, 'machine_issue_reported', $actor?->name ?? 'API', [Role::Coordinator]);
        }, 5);
    }

    public function dismiss(int $issueId, User $actor): void
    {
        $this->requireRole($actor, [Role::Coordinator]);
        $this->withIssue($issueId, function (MachineIssue $issue, Machine $machine) use ($actor): void {
            abort_unless($issue->status === 'pending', 422);
            $issue->update(['status' => 'dismissed', 'requested_by' => $actor->id]);
            $this->syncMachine($machine);
        });
    }

    public function assign(int $issueId, User $actor, string $description, int $priority, Role $role): void
    {
        $this->requireRole($actor, [Role::Coordinator]);
        abort_unless(in_array($role, [Role::Reparation, Role::Maintenance], true), 422);
        $this->withIssue($issueId, function (MachineIssue $issue, Machine $machine) use ($actor, $description, $priority, $role): void {
            abort_unless($issue->status === 'pending', 422);
            $issue->update([
                'status' => 'waiting', 'requested_by' => $actor->id, 'repair_description' => $description,
                'priority' => $priority, 'assigned_role' => $role->value,
            ]);
            $this->syncMachine($machine);
            $this->notify($machine, 'machine_repair_requested', $actor->name, [Role::Programmer, $role]);
        });
    }

    public function setWorkStatus(int $issueId, User $actor, string $status): void
    {
        abort_unless(in_array($status, ['waiting', 'in_progress'], true), 422);
        $this->withIssue($issueId, function (MachineIssue $issue) use ($actor, $status): void {
            $this->requireAssignedRole($actor, $issue);
            abort_unless(in_array($issue->status, ['waiting', 'in_progress'], true), 422);
            $issue->update(['status' => $status]);
        });
    }

    public function finish(int $issueId, User $actor, string $description, int $minutes): void
    {
        $this->withIssue($issueId, function (MachineIssue $issue, Machine $machine) use ($actor, $description, $minutes): void {
            $this->requireAssignedRole($actor, $issue);
            abort_unless($issue->status === 'in_progress' && $minutes > 0, 422);
            $issue->attempts()->create([
                'repaired_by' => $actor->id, 'assigned_role' => $issue->assigned_role,
                'description' => $description, 'duration_minutes' => $minutes, 'repaired_at' => now(),
            ]);
            $issue->update(['status' => 'awaiting_test']);
            $this->notify($machine, 'machine_repair_awaiting_test', $actor->name, [Role::Coordinator, Role::Operator, Role::Maintenance, Role::QualityManager]);
        });
    }

    public function test(int $issueId, User $actor, bool $passed, ?string $note): void
    {
        $this->requireRole($actor, [Role::Coordinator, Role::Operator, Role::Maintenance, Role::QualityManager]);
        $this->withIssue($issueId, function (MachineIssue $issue, Machine $machine) use ($actor, $passed, $note): void {
            abort_unless($issue->status === 'awaiting_test', 422);
            $issue->attempts()->latest('id')->firstOrFail()->update([
                'test_passed' => $passed, 'test_note' => $note, 'tested_by' => $actor->id, 'tested_at' => now(),
            ]);
            $issue->update(['status' => $passed ? 'completed' : 'failed']);
            $this->syncMachine($machine);
            if (! $passed) {
                $this->notify($machine, 'machine_repair_test_failed', $actor->name, [Role::Coordinator]);
            }
        });
    }

    public function reopen(int $issueId, User $actor, Role $role): void
    {
        $this->requireRole($actor, [Role::Coordinator]);
        abort_unless(in_array($role, [Role::Reparation, Role::Maintenance], true), 422);
        $this->withIssue($issueId, function (MachineIssue $issue, Machine $machine) use ($actor, $role): void {
            abort_unless($issue->status === 'failed', 422);
            $issue->update(['status' => 'waiting', 'assigned_role' => $role->value]);
            $this->notify($machine, 'machine_repair_requested', $actor->name, [Role::Programmer, $role]);
        });
    }

    private function withIssue(int $issueId, callable $callback): void
    {
        DB::transaction(function () use ($issueId, $callback): void {
            $machineId = MachineIssue::query()->findOrFail($issueId)->machine_id;
            $machine = Machine::query()->lockForUpdate()->findOrFail($machineId);
            $issue = $machine->issues()->lockForUpdate()->findOrFail($issueId);
            $callback($issue, $machine);
        }, 5);
    }

    private function syncMachine(Machine $machine): void
    {
        $open = $machine->issues()->whereNotIn('status', ['dismissed', 'completed'])->orderByDesc('id')->get();
        $baseline = $open->first() ?? $machine->issues()->latest('id')->firstOrFail();
        $stopped = $open->contains(fn (MachineIssue $issue): bool => $issue->status !== 'pending' || $issue->stops_production);
        $previouslyStopped = in_array($baseline->previous_status, ['stopped', 'broken', 'inactive', 'maintenance'], true);
        $machine->update([
            'status' => $open->isEmpty() ? $baseline->previous_status : ($previouslyStopped ? $baseline->previous_status : ($stopped ? 'stopped' : 'warning')),
            'problem_description' => $open->first()?->description ?? $baseline->previous_problem_description,
        ]);
    }

    private function requireAssignedRole(User $actor, MachineIssue $issue): void
    {
        abort_unless(in_array($actor->role, [Role::Admin, Role::Manager], true) || $actor->role?->value === $issue->assigned_role, 403);
    }

    private function requireRole(User $actor, array $roles): void
    {
        abort_unless(in_array($actor->role, [Role::Admin, Role::Manager], true) || in_array($actor->role, $roles, true), 403);
    }

    private function notify(Machine $machine, string $event, string $actor, array $roles): void
    {
        User::query()->whereIn('role', array_map(fn (Role $role): string => $role->value, $roles))
            ->each(fn (User $recipient) => $recipient->notify(new MachineRepairNotification($machine, $event, $actor)));
    }
}
