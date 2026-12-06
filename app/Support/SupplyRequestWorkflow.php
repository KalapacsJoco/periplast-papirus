<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\Photo;
use App\Models\SupplyRequest;
use App\Models\User;
use App\Notifications\ManagerRequestForwardedNotification;
use App\Notifications\SupplyRequestNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class SupplyRequestWorkflow
{
    public function visibleTo(User $user): Builder
    {
        return SupplyRequest::query()->when(
            ! in_array($user->role, [Role::Admin, Role::Coordinator], true),
            fn (Builder $query) => match ($user->role) {
                Role::Manager => $query->whereIn('status', ['manager_review', 'approved', 'ordered', 'received']),
                Role::Purchaser => $query->whereIn('status', ['approved', 'ordered', 'received']),
                default => $query->where('requested_by', $user->id),
            },
        );
    }

    public function canCreate(User $user): bool
    {
        return in_array($user->role, [Role::Admin, Role::Manager, Role::Coordinator, Role::Operator, Role::Maintenance], true);
    }

    public function canReview(User $user, SupplyRequest $request): bool
    {
        return match ($request->status) {
            'coordinator_review' => in_array($user->role, [Role::Coordinator, Role::Admin], true),
            'manager_review' => in_array($user->role, [Role::Manager, Role::Admin], true),
            default => false,
        };
    }

    /** @param array<int, UploadedFile> $photos */
    public function create(User $actor, array $data, array $photos): ?bool
    {
        abort_unless($this->canCreate($actor), 403);
        if (! in_array($actor->role, [Role::Coordinator, Role::Admin, Role::Manager], true)) {
            unset($data['supplier_source']);
        }
        $mailRequest = null;
        $this->transactionWithPhotos(function (array &$paths) use ($actor, $data, $photos, &$mailRequest): void {
            $direct = in_array($actor->role, [Role::Coordinator, Role::Manager, Role::Admin], true);
            $request = SupplyRequest::create($data + [
                'requested_by' => $actor->id,
                'coordinated_by' => $direct ? $actor->id : null,
                'status' => $direct ? 'manager_review' : 'coordinator_review',
            ]);
            $this->addPhotos($request, $actor, $photos, $paths);
            $this->record($request, $actor, 'created');
            $this->notify($request, $actor, $direct ? 'supply_manager_review' : 'supply_coordinator_review', $direct ? [Role::Manager] : [Role::Coordinator]);
            if ($actor->role === Role::Coordinator) {
                $mailRequest = $request;
            }
        });

        return $mailRequest ? $this->emailManager($mailRequest, $actor) : null;
    }

    /** @param array<int, UploadedFile> $photos */
    public function review(int $id, User $actor, array $data, array $photos, bool $return = false, ?string $reason = null): ?bool
    {
        $mailRequest = null;
        $this->transactionWithPhotos(function (array &$paths) use ($id, $actor, $data, $photos, $return, $reason, &$mailRequest): void {
            $request = SupplyRequest::query()->lockForUpdate()->findOrFail($id);
            abort_unless($this->canReview($actor, $request), 403);
            abort_unless(! $return || $request->status === 'manager_review', 422);
            if ($return && blank($reason)) {
                throw ValidationException::withMessages(['supplyReturnReason' => __('dashboard.supply_return_reason_required')]);
            }
            if ($request->photos()->count() + count($photos) > 5) {
                throw ValidationException::withMessages(['supplyPhotos' => __('dashboard.supply_photos_limit')]);
            }

            $managerReview = $request->status === 'manager_review';
            $request->update($data + [
                'status' => $return ? 'coordinator_review' : ($managerReview ? 'approved' : 'manager_review'),
                'coordinated_by' => $managerReview ? $request->coordinated_by : $actor->id,
                'approved_by' => $managerReview && ! $return ? $actor->id : null,
                'return_reason' => $return ? $reason : null,
            ]);
            $this->addPhotos($request, $actor, $photos, $paths);
            $action = $return ? 'returned' : ($managerReview ? 'approved' : 'forwarded');
            $this->record($request, $actor, $action, $return ? $reason : null);
            $event = $return ? 'supply_returned' : ($managerReview ? 'supply_approved' : 'supply_manager_review');
            $roles = $return ? [Role::Coordinator] : ($managerReview ? [Role::Purchaser] : [Role::Manager]);
            $this->notify($request, $actor, $event, $roles);

            if (! $managerReview && ! $return && $actor->role === Role::Coordinator) {
                $mailRequest = $request;
            }
        });

        return $mailRequest ? $this->emailManager($mailRequest, $actor) : null;
    }

    private function emailManager(SupplyRequest $request, User $actor): bool
    {
        $request->loadMissing(['requester', 'machine', 'mould']);
        $equipment = match ($request->purpose_type) {
            'machine' => 'Gép: '.($request->machine?->name ?? '-'),
            'mould' => 'Szerszám: '.($request->mould?->name ?? '-').($request->mould?->number ? ' ('.$request->mould->number.')' : ''),
            default => trans('dashboard.supply_purpose_plant', [], 'hu'),
        };
        $details = trans('dashboard.supply_item_number', [], 'hu').': '.($request->item_number ?? '-')
            .' · '.trans('dashboard.supply_quantity', [], 'hu').': '.$request->quantity;

        return app(ManagerRequestMailer::class)->send(new ManagerRequestForwardedNotification(
            trans('dashboard.manager_request_type_parts', [], 'hu'),
            $request->id,
            $request->requester?->name ?? '-',
            $actor->name,
            $equipment,
            $request->description,
            $details,
        ));
    }

    public function advance(int $id, User $actor, string $status): void
    {
        abort_unless(in_array($actor->role, [Role::Purchaser, Role::Manager, Role::Admin], true), 403);
        abort_unless(in_array($status, ['ordered', 'received'], true), 422);
        DB::transaction(function () use ($id, $actor, $status): void {
            $request = SupplyRequest::query()->lockForUpdate()->findOrFail($id);
            abort_unless($request->status === ($status === 'ordered' ? 'approved' : 'ordered'), 422);
            $request->update(['status' => $status]);
            $this->record($request, $actor, $status);
            $this->notify($request, $actor, 'supply_'.$status, [Role::Coordinator]);
        }, 5);
    }

    public function canEditSource(User $actor, SupplyRequest $request): bool
    {
        return in_array($actor->role, [Role::Purchaser, Role::Manager, Role::Admin], true)
            && in_array($request->status, ['approved', 'ordered', 'received'], true);
    }

    public function updateSource(int $id, User $actor, ?string $source): void
    {
        DB::transaction(function () use ($id, $actor, $source): void {
            $request = SupplyRequest::query()->lockForUpdate()->findOrFail($id);
            abort_unless($this->canEditSource($actor, $request), 403);
            $request->update(['supplier_source' => $source]);
            $this->record($request, $actor, 'source_updated');
        }, 5);
    }

    private function record(SupplyRequest $request, User $actor, string $action, ?string $note = null): void
    {
        $request->loadMissing(['machine', 'mould']);
        $details = match ($request->purpose_type) {
            'machine' => $request->machine?->name,
            'mould' => $request->mould ? $request->mould->name.($request->mould->number ? ' ('.$request->mould->number.')' : '') : null,
            default => null,
        };
        $request->events()->create([
            'user_id' => $actor->id, 'action' => $action, 'description' => $request->description,
            'item_number' => $request->item_number, 'quantity' => $request->quantity, 'note' => $note,
            'purpose_type' => $request->purpose_type, 'purpose_details' => $details, 'supplier_source' => $request->supplier_source,
        ]);
    }

    /** @param array<int, UploadedFile> $photos */
    private function addPhotos(SupplyRequest $request, User $actor, array $photos, array &$paths): void
    {
        foreach ($photos as $photo) {
            $attributes = Photo::attributesFromUpload($photo, $actor->id);
            if (! is_string($attributes['path']) || $attributes['path'] === '') {
                throw new \RuntimeException('Failed to store supply request photo.');
            }
            $paths[] = $attributes['path'];
            $request->photos()->create($attributes);
        }
    }

    private function transactionWithPhotos(callable $callback): void
    {
        $paths = [];
        try {
            DB::transaction(function () use ($callback, &$paths): void {
                $callback($paths);
            });
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                if (! Storage::disk('local')->delete($path)) {
                    report(new \RuntimeException('Failed to clean up a supply request photo.'));
                }
            }
            throw $exception;
        }
    }

    private function notify(SupplyRequest $request, User $actor, string $event, array $roles): void
    {
        User::query()->whereIn('role', array_map(fn (Role $role): string => $role->value, $roles))
            ->each(fn (User $recipient) => $recipient->notify(new SupplyRequestNotification($request, $event, $actor->name)));
    }
}
