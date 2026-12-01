<div wire:click.self="$set('showSupplySourceModal', false)" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4">
    <section role="dialog" aria-modal="true" aria-labelledby="supply-source-title" class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
        <h2 id="supply-source-title" class="text-xl font-bold">{{ $this->t('supply_source_edit') }}</h2>
        <form wire:submit="saveSupplySource" class="mt-4 space-y-4">
            <label class="block text-sm font-semibold">{{ $this->t('supply_source') }}
                <input wire:model="supplySource" maxlength="255" class="mt-1 w-full rounded-md border-slate-300">
                @error('supplySource')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="$set('showSupplySourceModal', false)" class="rounded-md px-4 py-2 text-sm font-bold text-slate-600">{{ $this->t('cancel') }}</button>
                <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('save') }}</button>
            </div>
        </form>
    </section>
</div>
