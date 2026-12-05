<section wire:poll.15s>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-900"><?php echo e($this->t('colors')); ?></h1>
        <label class="text-sm font-semibold text-slate-700">
            <?php echo e($this->t('color_barrel_filter')); ?>

            <select wire:model.live="colorBarrelFilter" class="ml-2 rounded-md border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="all"><?php echo e($this->t('color_barrel_all')); ?></option>
                <option value="barrel"><?php echo e($this->t('color_in_barrel')); ?></option>
                <option value="shelf"><?php echo e($this->t('color_not_in_barrel')); ?></option>
            </select>
        </label>
    </div>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $this->productionColors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $color): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <article <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'production-color-'.e($color->id).''; ?>wire:key="production-color-<?php echo e($color->id); ?>" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 class="font-bold text-slate-900"><?php echo e($color->name); ?></h2>
                <p class="mt-1 text-sm text-slate-600"><?php echo e($this->t('product_code')); ?>: <?php echo e($color->code); ?></p>
                <p class="mt-2 text-sm font-semibold text-slate-700"><?php echo e($this->t($color->in_barrel ? 'color_in_barrel' : 'color_not_in_barrel')); ?></p>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($color->place): ?><p class="mt-1 text-sm text-slate-500"><?php echo e($this->t('color_place')); ?>: <?php echo e($color->place); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </article>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            <p class="rounded-xl bg-white p-6 text-sm text-slate-500 sm:col-span-2 xl:col-span-3"><?php echo e($this->t('color_no_active')); ?></p>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
</section>
<?php /**PATH C:\Users\kalap\Herd\Papirus\resources\views/partials/production-colors.blade.php ENDPATH**/ ?>