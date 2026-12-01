@php($editingSupply = $supplyRequestId ? \App\Models\SupplyRequest::query()->find($supplyRequestId) : null)
<div wire:click.self="$set('showSupplyModal', false)" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4">
    <section role="dialog" aria-modal="true" aria-labelledby="supply-form-title" class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-xl bg-white p-5 shadow-xl">
        <h2 id="supply-form-title" class="text-xl font-bold">{{ $this->t($editingSupply ? 'supply_review' : 'supply_new') }}</h2>
        <form wire:submit="saveSupplyRequest" class="mt-4 space-y-4">
            <label class="block text-sm font-semibold">{{ $this->t('supply_description') }}
                <textarea wire:model="supplyDescription" maxlength="2000" rows="3" required class="mt-1 w-full rounded-md border-slate-300"></textarea>
                @error('supplyDescription')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="block text-sm font-semibold">{{ $this->t('supply_purpose') }}
                <select wire:model.live="supplyPurpose" required class="mt-1 w-full rounded-md border-slate-300">
                    <option value="">{{ $this->t('supply_select') }}</option>
                    <option value="machine">{{ $this->t('supply_purpose_machine') }}</option>
                    <option value="mould">{{ $this->t('supply_purpose_mould') }}</option>
                    <option value="plant">{{ $this->t('supply_purpose_plant') }}</option>
                </select>
                @error('supplyPurpose')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            @if ($supplyPurpose === 'machine')
                <label class="block text-sm font-semibold">{{ $this->t('supply_select_machine') }}
                    <select wire:model="supplyMachineId" required class="mt-1 w-full rounded-md border-slate-300">
                        <option value="">{{ $this->t('supply_select') }}</option>
                        @foreach ($this->supplyMachines as $machine)
                            <option value="{{ $machine->id }}">{{ $machine->name }}</option>
                        @endforeach
                    </select>
                    @error('supplyMachineId')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
            @elseif ($supplyPurpose === 'mould')
                <label class="block text-sm font-semibold">{{ $this->t('supply_select_mould') }}
                    <select wire:model="supplyMouldId" required class="mt-1 w-full rounded-md border-slate-300">
                        <option value="">{{ $this->t('supply_select') }}</option>
                        @foreach ($this->supplyMoulds as $mould)
                            <option value="{{ $mould->id }}">{{ $mould->name }}{{ $mould->number ? ' ('.$mould->number.')' : '' }}</option>
                        @endforeach
                    </select>
                    @error('supplyMouldId')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
            @endif
            <label class="block text-sm font-semibold">{{ $this->t('supply_item_number') }}
                <input wire:model="supplyItemNumber" maxlength="255" class="mt-1 w-full rounded-md border-slate-300">
                @error('supplyItemNumber')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="block text-sm font-semibold">{{ $this->t('supply_quantity') }}
                <input wire:model="supplyQuantity" type="number" min="1" max="1000000" required class="mt-1 w-full rounded-md border-slate-300">
                @error('supplyQuantity')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            @if ($this->canEnterSupplySource())
                <label class="block text-sm font-semibold">{{ $this->t('supply_source') }}
                    <input wire:model="supplySource" maxlength="255" class="mt-1 w-full rounded-md border-slate-300">
                    @error('supplySource')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
            @endif
            @if ($editingSupply && $editingSupply->photos->isNotEmpty())
                <div class="flex flex-wrap gap-2">
                    @foreach ($editingSupply->photos as $photo)
                        <a href="{{ $photo->url() }}" target="_blank" rel="noopener"><img src="{{ $photo->url() }}" alt="{{ $photo->original_name }}" class="h-20 w-20 rounded-md border border-slate-200 object-cover"></a>
                    @endforeach
                </div>
            @endif
            <label class="block text-sm font-semibold">{{ $this->t('supply_photos') }}
                <input wire:model="supplyPhotos" type="file" multiple accept="image/*" class="mt-1 block w-full text-sm">
                @error('supplyPhotos')<span class="text-red-600">{{ $message }}</span>@enderror
                @error('supplyPhotos.*')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            <div wire:loading wire:target="supplyPhotos" class="text-xs text-slate-500">{{ $this->t('uploading') }}</div>
            @if ($editingSupply?->status === 'manager_review')
                <label class="block text-sm font-semibold">{{ $this->t('supply_return_reason') }}
                    <textarea wire:model="supplyReturnReason" maxlength="2000" rows="2" class="mt-1 w-full rounded-md border-slate-300"></textarea>
                    @error('supplyReturnReason')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
            @endif
            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" wire:click="$set('showSupplyModal', false)" class="rounded-md px-4 py-2 text-sm font-bold text-slate-600">{{ $this->t('cancel') }}</button>
                @if ($editingSupply?->status === 'manager_review')
                    <button type="button" wire:click="saveSupplyRequest(true)" wire:loading.attr="disabled" class="rounded-md bg-amber-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('supply_return') }}</button>
                @endif
                <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t(! $editingSupply ? 'supply_submit' : ($editingSupply->status === 'manager_review' ? 'approve' : 'supply_forward')) }}</button>
            </div>
        </form>
    </section>
</div>
