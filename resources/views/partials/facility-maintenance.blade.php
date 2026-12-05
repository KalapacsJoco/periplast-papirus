<div wire:poll.60s class="space-y-5">
    @php($occurrences = $this->facilityMaintenanceOccurrences)
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-bold text-slate-900">{{ $this->t('maintenance_section_facility') }}</h2>
        @if ($this->canManageFacilityMaintenance())
            <button type="button" wire:click="openMaintenanceForm" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('facility_maintenance_new') }}</button>
        @endif
    </div>

    @if ($this->canManageFacilityMaintenance())
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h3 class="font-bold">{{ $this->t('facility_maintenance_plans') }}</h3>
            <div class="mt-3 space-y-3">
                @forelse ($this->facilityMaintenancePlans as $plan)
                    <article wire:key="facility-plan-{{ $plan->id }}" class="rounded-lg border border-slate-200 p-3">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h4 class="font-semibold">{{ $plan->title }}</h4>
                                @if ($plan->description)<p class="whitespace-pre-wrap text-sm">{{ $plan->description }}</p>@endif
                                <p class="mt-1 text-sm text-slate-600">{{ $this->t('facility_frequency_'.$plan->frequency) }} · {{ $this->t('facility_next_due') }}: {{ $plan->next_due_date?->format('Y-m-d') ?? '-' }}</p>
                                <p class="text-sm text-slate-600">{{ $this->t('facility_assignees') }}:
                                    {{ collect($plan->assignee_ids)->map(fn ($id) => $this->maintenanceAssignees->firstWhere('id', $id)?->name ?? '#'.$id)->join(' → ') }}
                                </p>
                            </div>
                            <div class="flex gap-2">
                                <button type="button" wire:click="openMaintenanceForm({{ $plan->id }})" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold">{{ $this->t('facility_edit') }}</button>
                                <button type="button" wire:click="deactivateMaintenancePlan({{ $plan->id }})" wire:confirm="{{ $this->t('facility_delete_confirm') }}" class="rounded-md bg-red-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('facility_delete') }}</button>
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">{{ $this->t('facility_no_plans') }}</p>
                @endforelse
            </div>
        </div>
    @endif

    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <h3 class="font-bold">{{ $this->t('facility_tasks_history') }}</h3>
        <div class="mt-3 space-y-3">
            @forelse ($occurrences as $occurrence)
                <article wire:key="facility-occurrence-{{ $occurrence->id }}" class="rounded-lg border border-slate-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <h4 class="font-semibold">{{ $occurrence->title }}</h4>
                        <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-bold">{{ $this->t('facility_status_'.$occurrence->status) }}</span>
                    </div>
                    @if ($occurrence->description)<p class="mt-1 whitespace-pre-wrap text-sm">{{ $occurrence->description }}</p>@endif
                    <p class="mt-2 text-sm text-slate-600">{{ $this->t('facility_due') }}: {{ $occurrence->due_date->format('Y-m-d') }} · {{ $this->t('facility_assignee') }}: {{ $occurrence->assignee_name }}</p>
                    @if ($occurrence->started_at)<p class="text-sm text-slate-600">{{ $this->t('facility_started_at') }}: {{ $occurrence->started_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i') }}</p>@endif
                    @if ($occurrence->completed_at)<p class="text-sm text-slate-600">{{ $this->t('facility_completed_at') }}: {{ $occurrence->completed_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i') }}</p>@endif
                    @if ($occurrence->completion_note)<p class="mt-2 whitespace-pre-wrap text-sm">{{ $this->t('facility_completion_note') }}: {{ $occurrence->completion_note }}</p>@endif
                    @if ($occurrence->assignee_id === auth()->id() && $occurrence->status === 'pending')
                        <button type="button" wire:click="startFacilityMaintenance({{ $occurrence->id }})" wire:loading.attr="disabled" class="mt-3 rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('facility_start') }}</button>
                    @elseif ($occurrence->assignee_id === auth()->id() && $occurrence->status === 'in_progress')
                        <form wire:submit="finishFacilityMaintenance({{ $occurrence->id }})" class="mt-3 space-y-2">
                            <label class="block text-sm font-semibold">{{ $this->t('facility_completion_note') }}
                                <textarea wire:model="maintenanceCompletionNotes.{{ $occurrence->id }}" maxlength="2000" class="mt-1 w-full rounded-md border-slate-300"></textarea>
                                @error('maintenanceCompletionNotes.'.$occurrence->id)<span class="text-red-600">{{ $message }}</span>@enderror
                            </label>
                            <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('facility_finish') }}</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="text-sm text-slate-500">{{ $this->t('facility_no_tasks') }}</p>
            @endforelse
        </div>
    </div>

    @if ($showMaintenanceForm && $this->canManageFacilityMaintenance())
        <div wire:click.self="$set('showMaintenanceForm', false)" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4">
            <form wire:submit="saveMaintenancePlan" role="dialog" aria-modal="true" aria-labelledby="facility-form-title" class="max-h-[90vh] w-full max-w-2xl space-y-4 overflow-y-auto rounded-xl bg-white p-5 shadow-xl">
                <h3 id="facility-form-title" class="text-xl font-bold">{{ $this->t($maintenancePlanId ? 'facility_edit' : 'facility_maintenance_new') }}</h3>
                <label class="block text-sm font-semibold">{{ $this->t('facility_title') }}
                    <input wire:model="maintenanceTitle" maxlength="255" required class="mt-1 w-full rounded-md border-slate-300">
                    @error('maintenanceTitle')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-semibold">{{ $this->t('facility_description') }}
                    <textarea wire:model="maintenanceDescription" maxlength="2000" class="mt-1 w-full rounded-md border-slate-300"></textarea>
                    @error('maintenanceDescription')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block text-sm font-semibold">{{ $this->t('facility_frequency') }}
                        <select wire:model="maintenanceFrequency" class="mt-1 w-full rounded-md border-slate-300">
                            @foreach (['once', 'weekly', 'monthly', 'semiannual', 'annual'] as $frequency)
                                <option value="{{ $frequency }}">{{ $this->t('facility_frequency_'.$frequency) }}</option>
                            @endforeach
                        </select>
                        @error('maintenanceFrequency')<span class="text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block text-sm font-semibold">{{ $this->t('facility_first_due') }}
                        <input type="date" wire:model="maintenanceFirstDueDate" min="{{ now(config('app.display_timezone'))->toDateString() }}" required class="mt-1 w-full rounded-md border-slate-300">
                        @error('maintenanceFirstDueDate')<span class="text-red-600">{{ $message }}</span>@enderror
                    </label>
                </div>
                <label class="block text-sm font-semibold">{{ $this->t('facility_assignment') }}
                    <select wire:model.live="maintenanceAssignment" class="mt-1 w-full rounded-md border-slate-300">
                        <option value="single">{{ $this->t('facility_single') }}</option>
                        <option value="rotation">{{ $this->t('facility_rotation') }}</option>
                    </select>
                    @error('maintenanceAssignment')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
                <div>
                    <label class="block text-sm font-semibold">{{ $this->t('facility_add_assignee') }}
                        <select wire:model="maintenanceAssigneeCandidate" class="mt-1 w-full rounded-md border-slate-300">
                            <option value="">{{ $this->t('repair_select') }}</option>
                            @foreach ($this->maintenanceAssignees as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} ({{ $this->t('facility_role_'.$user->role->value) }})</option>
                            @endforeach
                        </select>
                    </label>
                    @error('maintenanceAssigneeCandidate')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                    <button type="button" wire:click="addMaintenanceAssignee" class="mt-2 rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold">{{ $this->t('facility_add') }}</button>
                    <ol class="mt-2 space-y-2">
                        @foreach ($maintenanceAssigneeIds as $index => $userId)
                            <li wire:key="facility-assignee-{{ $userId }}" class="flex flex-wrap items-center gap-2 text-sm">
                                <span class="font-semibold">{{ $index + 1 }}. {{ $this->maintenanceAssignees->firstWhere('id', $userId)?->name ?? '#'.$userId }}</span>
                                @if ($index > 0)<button type="button" wire:click="moveMaintenanceAssignee({{ $index }}, -1)" aria-label="{{ $this->t('facility_move_up') }}" class="rounded border px-2">↑</button>@endif
                                @if ($index < count($maintenanceAssigneeIds) - 1)<button type="button" wire:click="moveMaintenanceAssignee({{ $index }}, 1)" aria-label="{{ $this->t('facility_move_down') }}" class="rounded border px-2">↓</button>@endif
                                <button type="button" wire:click="removeMaintenanceAssignee({{ $index }})" class="rounded border px-2">{{ $this->t('facility_remove') }}</button>
                            </li>
                        @endforeach
                    </ol>
                    @error('maintenanceAssigneeIds')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    @error('maintenanceAssigneeIds.*')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                @if ($maintenancePlanId)<p class="text-sm text-slate-600">{{ $this->t('facility_edit_hint') }}</p>@endif
                <div class="flex gap-2">
                    <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('facility_save') }}</button>
                    <button type="button" wire:click="$set('showMaintenanceForm', false)" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold">{{ $this->t('cancel') }}</button>
                </div>
            </form>
        </div>
    @endif
</div>
