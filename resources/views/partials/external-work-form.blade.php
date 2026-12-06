<div wire:click.self="$set('showExternalWorkForm', false)" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4">
    <section role="dialog" aria-modal="true" aria-labelledby="external-work-form-title" class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-xl bg-white p-5 shadow-xl">
        @if ($externalWorkRequestId !== null)
            <h2 id="external-work-form-title" class="text-xl font-bold">{{ $this->t('external_work_resolve') }}</h2>
            <form wire:submit="resolveExternalWorkRequest({{ $externalWorkRequestId }})" class="mt-4 space-y-4">
                <label class="block text-sm font-semibold">{{ $this->t('external_work_resolution') }}
                    <textarea wire:model="externalWorkResolution" maxlength="2000" rows="3" required class="mt-1 w-full rounded-md border-slate-300"></textarea>
                    @error('externalWorkResolution')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-semibold">{{ $this->t('external_work_visit_date') }}
                    <input wire:model="externalWorkVisitDate" type="date" required class="mt-1 w-full rounded-md border-slate-300">
                    @error('externalWorkVisitDate')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-semibold">{{ $this->t('external_work_duration') }} ({{ $this->t('repair_minutes') }})
                    <input wire:model="externalWorkDuration" type="number" min="1" max="1000000" required class="mt-1 w-full rounded-md border-slate-300">
                    @error('externalWorkDuration')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showExternalWorkForm', false)" class="rounded-md px-4 py-2 text-sm font-bold text-slate-600">{{ $this->t('cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('external_work_resolve') }}</button>
                </div>
            </form>
        @else
            <h2 id="external-work-form-title" class="text-xl font-bold">{{ $this->t('external_work_new') }}</h2>
            <form wire:submit="saveExternalWorkRequest" class="mt-4 space-y-4">
                <label class="block text-sm font-semibold">{{ $this->t('external_work_asset_type') }}
                    <select wire:model.live="externalWorkAssetType" required class="mt-1 w-full rounded-md border-slate-300">
                        <option value="">{{ $this->t('supply_select') }}</option>
                        <option value="machine">{{ $this->t('external_work_asset_machine') }}</option>
                        <option value="peripheral">{{ $this->t('external_work_asset_peripheral') }}</option>
                        <option value="equipment">{{ $this->t('external_work_asset_equipment') }}</option>
                    </select>
                    @error('externalWorkAssetType')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
                @if ($externalWorkAssetType === 'machine')
                    <label class="block text-sm font-semibold">{{ $this->t('supply_select_machine') }}
                        <select wire:model="externalWorkMachineId" required class="mt-1 w-full rounded-md border-slate-300">
                            <option value="">{{ $this->t('supply_select') }}</option>
                            @foreach ($this->supplyMachines as $machine)
                                <option value="{{ $machine->id }}">{{ $machine->name }}</option>
                            @endforeach
                        </select>
                        @error('externalWorkMachineId')<span class="text-red-600">{{ $message }}</span>@enderror
                    </label>
                @elseif (in_array($externalWorkAssetType, ['peripheral', 'equipment'], true))
                    <label class="block text-sm font-semibold">{{ $this->t('external_work_asset_name') }}
                        <input wire:model="externalWorkAssetName" maxlength="255" required class="mt-1 w-full rounded-md border-slate-300">
                        @error('externalWorkAssetName')<span class="text-red-600">{{ $message }}</span>@enderror
                    </label>
                @endif
                <label class="block text-sm font-semibold">{{ $this->t('external_work_problem') }}
                    <textarea wire:model="externalWorkDescription" maxlength="2000" rows="3" required class="mt-1 w-full rounded-md border-slate-300"></textarea>
                    @error('externalWorkDescription')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-semibold">{{ $this->t('external_work_company') }}
                    <select wire:model.live="externalWorkCompanyChoice" required class="mt-1 w-full rounded-md border-slate-300">
                        <option value="Teleglob">Teleglob</option>
                        <option value="Eurato">Eurato</option>
                        <option value="other">{{ $this->t('external_work_other_company') }}</option>
                    </select>
                </label>
                @if ($externalWorkCompanyChoice === 'other')
                    <label class="block text-sm font-semibold">{{ $this->t('external_work_company_name') }}
                        <input wire:model="externalWorkCompany" maxlength="255" required class="mt-1 w-full rounded-md border-slate-300">
                        @error('externalWorkCompany')<span class="text-red-600">{{ $message }}</span>@enderror
                    </label>
                @endif
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showExternalWorkForm', false)" class="rounded-md px-4 py-2 text-sm font-bold text-slate-600">{{ $this->t('cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('external_work_submit') }}</button>
                </div>
            </form>
        @endif
    </section>
</div>
