<div wire:click.self="$set('showSupplySourceModal', false)" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4">
    <section role="dialog" aria-modal="true" aria-labelledby="supply-source-title" class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
        <h2 id="supply-source-title" class="text-xl font-bold"><?php echo e($this->t('supply_source_edit')); ?></h2>
        <form wire:submit="saveSupplySource" class="mt-4 space-y-4">
            <label class="block text-sm font-semibold"><?php echo e($this->t('supply_source')); ?>

                <input wire:model="supplySource" maxlength="255" class="mt-1 w-full rounded-md border-slate-300">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['supplySource'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </label>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="$set('showSupplySourceModal', false)" class="rounded-md px-4 py-2 text-sm font-bold text-slate-600"><?php echo e($this->t('cancel')); ?></button>
                <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white"><?php echo e($this->t('save')); ?></button>
            </div>
        </form>
    </section>
</div>
<?php /**PATH C:\Users\kalap\Herd\Papirus\resources\views/partials/supply-source-form.blade.php ENDPATH**/ ?>