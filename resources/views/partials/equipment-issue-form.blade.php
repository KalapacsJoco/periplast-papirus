@if ($this->canDo(\App\Enums\Role::REPORT_EQUIPMENT_WARNING) || $this->canDo(\App\Enums\Role::STOP_MACHINE))
    <form wire:submit="reportEquipmentIssue('{{ $equipment }}')" class="space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
        <h3 class="font-bold">{{ $this->t('equipment_issue_new') }}</h3>
        <label class="block text-sm font-semibold">{{ $this->t('equipment_issue_type') }}
            <select wire:model="equipmentIssueType" class="mt-1 w-full rounded-md border-slate-300">
                @if ($this->canDo(\App\Enums\Role::REPORT_EQUIPMENT_WARNING))
                    <option value="warning">{{ $this->t('equipment_issue_warning') }}</option>
                @endif
                @if ($this->canDo(\App\Enums\Role::STOP_MACHINE))
                    <option value="fault">{{ $this->t('equipment_issue_fault') }}</option>
                @endif
            </select>
            @error('equipmentIssueType')<span class="text-red-600">{{ $message }}</span>@enderror
        </label>
        <label class="block text-sm font-semibold">{{ $this->t('equipment_issue_description') }}
            <textarea wire:model="equipmentIssueDescription" maxlength="2000" required class="mt-1 w-full rounded-md border-slate-300"></textarea>
            @error('equipmentIssueDescription')<span class="text-red-600">{{ $message }}</span>@enderror
        </label>
        <p class="text-sm text-slate-600">{{ $this->t('equipment_issue_hint') }}</p>
        @if ($equipment === 'mould')
            <p class="text-sm text-slate-600">{{ $this->t('equipment_issue_mould_history') }}</p>
        @endif
        <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('equipment_issue_submit') }}</button>
        @if ($equipmentIssueSaved)
            <p role="status" class="text-sm text-emerald-700">{{ $this->t('equipment_issue_saved') }}</p>
        @endif
    </form>
@endif
