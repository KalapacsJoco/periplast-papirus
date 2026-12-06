<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\ExternalWorkRequest;
use App\Models\User;
use App\Notifications\ExternalWorkRequestNotification;
use App\Notifications\ManagerRequestForwardedNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class ExternalWorkRequestWorkflow
{
    public function visibleTo(User $user): Builder
    {
        return ExternalWorkRequest::query()->when(
            ! in_array($user->role, [Role::Admin, Role::Coordinator], true),
            fn (Builder $query) => match ($user->role) {
                Role::Manager => $query->whereIn('status', ['manager_review', 'in_progress', 'completed']),
                default => $query->where('requested_by', $user->id),
            },
        );
    }

    public function canCreate(User $user): bool
    {
        return in_array($user->role, [Role::Admin, Role::Coordinator, Role::Operator], true);
    }

    public function canForward(User $user, ExternalWorkRequest $request): bool
    {
        return in_array($user->role, [Role::Admin, Role::Coordinator], true)
            && $request->status === 'coordinator_review';
    }

    public function canStart(User $user, ExternalWorkRequest $request): bool
    {
        return in_array($user->role, [Role::Admin, Role::Manager], true)
            && $request->status === 'manager_review';
    }

    public function canResolve(User $user, ExternalWorkRequest $request): bool
    {
        return in_array($user->role, [Role::Admin, Role::Coordinator], true)
            && $request->status === 'in_progress';
    }

    public function create(User $actor, array $data): ExternalWorkRequest
    {
        abort_unless($this->canCreate($actor), 403);

        return DB::transaction(function () use ($actor, $data): ExternalWorkRequest {
            $request = ExternalWorkRequest::create($data + [
                'requested_by' => $actor->id,
                'status' => 'coordinator_review',
            ]);
            $this->record($request, $actor, 'reported');
            $this->notify($request, $actor, 'external_work_coordinator_review', [Role::Coordinator]);

            return $request;
        }, 5);
    }

    public function forward(int $id, User $actor): void
    {
        DB::transaction(function () use ($id, $actor): void {
            $request = ExternalWorkRequest::query()->lockForUpdate()->findOrFail($id);
            abort_unless($this->canForward($actor, $request), 403);
            $request->update(['status' => 'manager_review', 'coordinated_by' => $actor->id]);
            $this->record($request, $actor, 'forwarded');
            $this->notify($request, $actor, 'external_work_manager_review', [Role::Manager]);

            if ($actor->role === Role::Coordinator) {
                $request->loadMissing(['requester', 'machine']);
                $assetType = trans('dashboard.external_work_asset_'.$request->asset_type, [], 'hu');
                $equipment = $assetType.': '.($request->machine?->name ?? $request->asset_name ?? '-');
                $details = trans('dashboard.external_work_company', [], 'hu').': '.$request->company;

                Notification::send(Notification::routes(['mail' => config('papirus.manager_email')]),
                    new ManagerRequestForwardedNotification(
                        trans('dashboard.manager_request_type_external', [], 'hu'),
                        $request->id,
                        $request->requester?->name ?? '-',
                        $actor->name,
                        $equipment,
                        $request->description,
                        $details,
                    ),
                );
            }
        }, 5);
    }

    public function start(int $id, User $actor): void
    {
        DB::transaction(function () use ($id, $actor): void {
            $request = ExternalWorkRequest::query()->lockForUpdate()->findOrFail($id);
            abort_unless($this->canStart($actor, $request), 403);
            $request->update(['status' => 'in_progress', 'started_by' => $actor->id]);
            $this->record($request, $actor, 'started');
            $this->notify($request, $actor, 'external_work_in_progress', [Role::Coordinator]);
        }, 5);
    }

    public function resolve(int $id, User $actor, string $resolution, int $durationMinutes, string $visitDate): void
    {
        DB::transaction(function () use ($id, $actor, $resolution, $durationMinutes, $visitDate): void {
            $request = ExternalWorkRequest::query()->lockForUpdate()->findOrFail($id);
            abort_unless($this->canResolve($actor, $request), 403);
            $request->update([
                'status' => 'completed',
                'resolution' => $resolution,
                'duration_minutes' => $durationMinutes,
                'visit_date' => $visitDate,
                'resolved_by' => $actor->id,
            ]);
            $this->record($request, $actor, 'resolved', $resolution);
            $this->notify($request, $actor, 'external_work_completed', [Role::Manager, Role::Coordinator]);
        }, 5);
    }

    private function record(ExternalWorkRequest $request, User $actor, string $action, ?string $note = null): void
    {
        $request->events()->create(['user_id' => $actor->id, 'action' => $action, 'note' => $note]);
    }

    /** @param array<int, Role> $roles */
    private function notify(ExternalWorkRequest $request, User $actor, string $event, array $roles): void
    {
        User::query()->whereIn('role', array_map(fn (Role $role): string => $role->value, $roles))
            ->each(fn (User $recipient) => $recipient->notify(new ExternalWorkRequestNotification($request, $event, $actor->name)));
    }
}
