<div class="space-y-4">
    @if ($machineLogTab === 'warnings')
        @include('partials.equipment-issue-form', ['equipment' => 'machine'])
    @endif
    @php($issues = $machine->issues->filter(fn ($issue) => $machineLogTab === 'warnings' ? in_array($issue->status, ['pending', 'dismissed'], true) : ! in_array($issue->status, ['pending', 'dismissed'], true)))
    @forelse ($issues as $issue)
        <div wire:key="machine-issue-{{ $issue->id }}" class="rounded-lg border border-slate-200 p-4">
            <div class="flex flex-wrap justify-between gap-2 text-sm">
                <strong>{{ $this->t($issue->stops_production ? 'machine_issue_stopped' : 'machine_issue_warning') }} · {{ $this->t('machine_issue_status_'.$issue->status) }}</strong>
                @if ($issue->priority)<span>{{ $this->t('repair_priority_short') }}: {{ $issue->priority }} · {{ $this->t('repair_role_'.$issue->assigned_role) }}</span>@endif
            </div>
            <p class="mt-1 text-xs text-slate-500">{{ $this->t('signed_by') }}: {{ $issue->reporter?->name ?? '-' }} · {{ $issue->created_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i') }} · {{ $issue->order?->order_number ?? '-' }}</p>
            <p class="mt-2 whitespace-pre-wrap text-sm">{{ $issue->description }}</p>
            @if ($issue->status === 'dismissed')
                <p class="mt-1 text-xs text-slate-500">{{ $this->t('requested_by') }}: {{ $issue->requester?->name ?? '-' }}</p>
            @endif
            @if ($issue->repair_description)
                <p class="mt-2 whitespace-pre-wrap text-sm"><strong>{{ $this->t('repair_problem') }}:</strong> {{ $issue->repair_description }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $this->t('requested_by') }}: {{ $issue->requester?->name ?? '-' }}</p>
            @endif

            @foreach ($issue->attempts as $attempt)
                <div class="mt-3 rounded-md bg-slate-50 p-3 text-sm">
                    <p class="font-semibold">{{ $this->t('repair_work_done') }} · {{ $attempt->repairer?->name ?? '-' }} · {{ $this->t('repair_role_'.$attempt->assigned_role) }}</p>
                    <p class="mt-1 whitespace-pre-wrap">{{ $attempt->description }}</p>
                    <p class="mt-1 text-slate-600">{{ $this->t('repair_duration') }}: {{ intdiv($attempt->duration_minutes, 60) }} {{ $this->t('repair_hours') }} {{ $attempt->duration_minutes % 60 }} {{ $this->t('repair_minutes') }} · {{ $attempt->repaired_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i') }}</p>
                    @if ($attempt->tested_at)
                        <p class="mt-2 font-semibold">{{ $this->t($attempt->test_passed ? 'repair_test_passed' : 'repair_test_failed') }} · {{ $attempt->tester?->name ?? '-' }} · {{ $attempt->tested_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i') }}</p>
                        @if ($attempt->test_note)<p class="whitespace-pre-wrap">{{ $attempt->test_note }}</p>@endif
                    @endif
                </div>
            @endforeach

            @if ($issue->status === 'pending' && $this->canManageMouldRepairs())
                <button type="button" wire:click="dismissMachineIssue({{ $issue->id }})" wire:confirm="{{ $this->t('warning_dismiss_confirm') }}" wire:loading.attr="disabled" class="mt-3 rounded-md bg-slate-600 px-3 py-2 text-sm font-bold text-white">{{ $this->t('warning_dismiss') }}</button>
                <form wire:submit="assignMachineRepair({{ $issue->id }})" class="mt-3 grid gap-3 rounded-lg bg-slate-50 p-4 sm:grid-cols-2">
                    <h3 class="font-bold sm:col-span-2">{{ $this->t('repair_new') }}</h3>
                    <label class="text-sm font-semibold sm:col-span-2">{{ $this->t('repair_problem') }}
                        <textarea wire:model="machineRepairDescriptions.{{ $issue->id }}" maxlength="2000" required class="mt-1 w-full rounded-md border-slate-300"></textarea>
                        @error('machineRepairDescriptions.'.$issue->id)<span class="text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="text-sm font-semibold">{{ $this->t('repair_priority') }}
                        <select wire:model="machineRepairPriorities.{{ $issue->id }}" required class="mt-1 w-full rounded-md border-slate-300">
                            <option value="">{{ $this->t('repair_select') }}</option>
                            @for ($priority = 1; $priority <= 5; $priority++)<option value="{{ $priority }}">{{ $priority }}</option>@endfor
                        </select>
                        @error('machineRepairPriorities.'.$issue->id)<span class="text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="text-sm font-semibold">{{ $this->t('repair_assigned_role') }}
                        <select wire:model="machineRepairRoles.{{ $issue->id }}" required class="mt-1 w-full rounded-md border-slate-300">
                            <option value="">{{ $this->t('repair_select') }}</option>
                            <option value="reparation">{{ $this->t('repair_role_reparation') }}</option>
                            <option value="maintenance">{{ $this->t('repair_role_maintenance') }}</option>
                        </select>
                        @error('machineRepairRoles.'.$issue->id)<span class="text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <button type="submit" wire:loading.attr="disabled" class="w-fit rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('repair_submit') }}</button>
                </form>
            @endif
            @if (in_array($issue->status, ['waiting', 'in_progress'], true) && $this->canWorkOnMouldRepair($issue->assigned_role))
                <button wire:click="setMachineRepairWorkStatus({{ $issue->id }}, '{{ $issue->status === 'waiting' ? 'in_progress' : 'waiting' }}')" wire:loading.attr="disabled" class="mt-3 rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t($issue->status === 'waiting' ? 'repair_start' : 'repair_wait') }}</button>
                @if ($issue->status === 'in_progress')
                    <form wire:submit="finishMachineRepair({{ $issue->id }})" class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="text-sm font-semibold sm:col-span-2">{{ $this->t('repair_work_done') }}
                            <textarea wire:model="machineRepairWorkDescriptions.{{ $issue->id }}" maxlength="2000" required class="mt-1 w-full rounded-md border-slate-300"></textarea>
                            @error('machineRepairWorkDescriptions.'.$issue->id)<span class="text-red-600">{{ $message }}</span>@enderror
                        </label>
                        <label class="text-sm font-semibold">{{ $this->t('repair_hours') }}
                            <input wire:model="machineRepairHours.{{ $issue->id }}" type="number" min="0" max="10000" required class="mt-1 w-full rounded-md border-slate-300">
                            @error('machineRepairHours.'.$issue->id)<span class="text-red-600">{{ $message }}</span>@enderror
                        </label>
                        <label class="text-sm font-semibold">{{ $this->t('repair_minutes') }}
                            <input wire:model="machineRepairMinutes.{{ $issue->id }}" type="number" min="0" max="59" required class="mt-1 w-full rounded-md border-slate-300">
                            @error('machineRepairMinutes.'.$issue->id)<span class="text-red-600">{{ $message }}</span>@enderror
                        </label>
                        <button type="submit" wire:loading.attr="disabled" class="w-fit rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('repair_finish') }}</button>
                    </form>
                @endif
            @endif
            @if ($issue->status === 'awaiting_test' && $this->canTestMouldRepair())
                <div class="mt-4 space-y-3 rounded-md border border-amber-300 bg-amber-50 p-3">
                    <p class="text-sm font-semibold">{{ $this->t('machine_repair_test_instruction') }}</p>
                    <label class="block text-sm">{{ $this->t('repair_test_note') }}
                        <textarea wire:model="machineRepairTestNotes.{{ $issue->id }}" maxlength="2000" class="mt-1 w-full rounded-md border-slate-300"></textarea>
                        @error('machineRepairTestNotes.'.$issue->id)<span class="text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <div class="flex flex-wrap gap-2">
                        <button wire:click="testMachineRepair({{ $issue->id }}, true)" wire:loading.attr="disabled" class="rounded-md bg-emerald-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('repair_test_passed') }}</button>
                        <button wire:click="testMachineRepair({{ $issue->id }}, false)" wire:loading.attr="disabled" class="rounded-md bg-red-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('repair_test_failed') }}</button>
                    </div>
                </div>
            @endif
            @if ($issue->status === 'failed' && $this->canManageMouldRepairs())
                <form wire:submit="reopenMachineRepair({{ $issue->id }})" class="mt-4 flex flex-wrap items-end gap-3">
                    <label class="text-sm font-semibold">{{ $this->t('repair_assigned_role') }}
                        <select wire:model="machineRepairReopenRoles.{{ $issue->id }}" required class="mt-1 block rounded-md border-slate-300">
                            <option value="">{{ $this->t('repair_select') }}</option>
                            <option value="reparation">{{ $this->t('repair_role_reparation') }}</option>
                            <option value="maintenance">{{ $this->t('repair_role_maintenance') }}</option>
                        </select>
                        @error('machineRepairReopenRoles.'.$issue->id)<span class="text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('repair_reopen') }}</button>
                </form>
            @endif
        </div>
    @empty
        <p class="text-sm text-slate-500">{{ $this->t($machineLogTab === 'warnings' ? 'warning_none' : 'machine_repair_history_empty') }}</p>
    @endforelse
</div>
