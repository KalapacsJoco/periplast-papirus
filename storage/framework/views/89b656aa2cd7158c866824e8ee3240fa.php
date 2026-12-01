<section wire:poll.15s class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-900"><?php echo e($this->t('supply_requests')); ?></h1>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->canCreateSupplyRequest()): ?>
            <button type="button" wire:click="openSupplyRequestForm" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white"><?php echo e($this->t('supply_new')); ?></button>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $this->supplyRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $supply): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <?php ($cardColor = match ($supply->status) {
            'coordinator_review' => 'border-amber-300 bg-amber-50',
            'manager_review' => 'border-orange-300 bg-orange-50',
            'approved' => 'border-slate-200 bg-violet-50',
            'ordered' => 'border-blue-300 bg-blue-50',
            'received' => 'border-emerald-300 bg-emerald-50',
            default => 'border-slate-200 bg-white',
        }); ?>
        <article <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'supply-'.e($supply->id).''; ?>wire:key="supply-<?php echo e($supply->id); ?>" class="rounded-xl border p-5 shadow-sm <?php echo e($cardColor); ?>">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-bold">#<?php echo e($supply->id); ?> · <?php echo e($this->t('supply_status_'.$supply->status)); ?></h2>
                <time class="text-xs text-slate-500"><?php echo e($supply->created_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i')); ?></time>
            </div>
            <p class="mt-1 text-xs text-slate-500"><?php echo e($this->t('requested_by')); ?>: <?php echo e($supply->requester?->name ?? '-'); ?></p>
            <p class="mt-3 whitespace-pre-wrap text-sm"><?php echo e($supply->description); ?></p>
            <p class="mt-2 text-sm"><?php echo e($this->t('supply_item_number')); ?>: <?php echo e($supply->item_number ?? '-'); ?> · <?php echo e($this->t('supply_quantity')); ?>: <?php echo e($supply->quantity); ?></p>
            <p class="mt-1 text-sm">
                <?php echo e($this->t('supply_purpose')); ?>: <?php echo e($this->t('supply_purpose_'.($supply->purpose_type ?? 'unspecified'))); ?>

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($supply->purpose_type === 'machine' && $supply->machine): ?>
                    · <?php echo e($supply->machine->name); ?>

                <?php elseif($supply->purpose_type === 'mould' && $supply->mould): ?>
                    · <?php echo e($supply->mould->name); ?><?php echo e($supply->mould->number ? ' ('.$supply->mould->number.')' : ''); ?>

                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </p>
            <p class="mt-1 text-sm"><?php echo e($this->t('supply_source')); ?>: <?php echo e($supply->supplier_source ?? '-'); ?></p>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($supply->return_reason): ?>
                <p class="mt-3 rounded-md bg-amber-50 p-3 text-sm text-amber-900"><strong><?php echo e($this->t('supply_return_reason')); ?>:</strong> <?php echo e($supply->return_reason); ?></p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($supply->photos->isNotEmpty()): ?>
                <div class="mt-3 flex flex-wrap gap-2">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $supply->photos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $photo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <a href="<?php echo e($photo->url()); ?>" target="_blank" rel="noopener"><img src="<?php echo e($photo->url()); ?>" alt="<?php echo e($photo->original_name); ?>" class="h-24 w-24 rounded-md border border-slate-200 object-cover"></a>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <div class="mt-4 flex flex-wrap gap-2">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->canReviewSupplyRequest($supply)): ?>
                    <button type="button" wire:click="editSupplyRequest(<?php echo e($supply->id); ?>)" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white"><?php echo e($this->t('supply_review')); ?></button>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->canEditSupplySource($supply)): ?>
                    <button type="button" wire:click="editSupplySource(<?php echo e($supply->id); ?>)" class="rounded-md border border-teal-700 bg-white px-3 py-2 text-sm font-bold text-teal-800"><?php echo e($this->t('supply_source_edit')); ?></button>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->canAdvanceSupplyRequest() && $supply->status === 'approved'): ?>
                    <button type="button" wire:click="advanceSupplyRequest(<?php echo e($supply->id); ?>, 'ordered')" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white"><?php echo e($this->t('supply_mark_ordered')); ?></button>
                <?php elseif($this->canAdvanceSupplyRequest() && $supply->status === 'ordered'): ?>
                    <button type="button" wire:click="advanceSupplyRequest(<?php echo e($supply->id); ?>, 'received')" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white"><?php echo e($this->t('supply_mark_received')); ?></button>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
            <details class="mt-4 text-sm">
                <summary class="cursor-pointer font-semibold"><?php echo e($this->t('supply_history')); ?></summary>
                <ol class="mt-2 space-y-2">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $supply->events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <li class="rounded-md bg-slate-50 p-2">
                            <span class="font-semibold"><?php echo e($this->t('supply_event_'.$event->action)); ?></span>
                            · <?php echo e($event->user?->name ?? '-'); ?> · <?php echo e($event->created_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i')); ?>

                            <p class="whitespace-pre-wrap"><?php echo e($event->description); ?> · <?php echo e($this->t('supply_item_number')); ?>: <?php echo e($event->item_number ?? '-'); ?> · <?php echo e($this->t('supply_quantity')); ?>: <?php echo e($event->quantity); ?></p>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($event->purpose_type): ?>
                                <p><?php echo e($this->t('supply_purpose')); ?>: <?php echo e($this->t('supply_purpose_'.$event->purpose_type)); ?><?php echo e($event->purpose_details ? ' · '.$event->purpose_details : ''); ?></p>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($event->supplier_source !== null): ?><p><?php echo e($this->t('supply_source')); ?>: <?php echo e($event->supplier_source); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($event->note): ?><p class="whitespace-pre-wrap"><?php echo e($event->note); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </li>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </ol>
            </details>
        </article>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        <p class="rounded-xl bg-white p-6 text-sm text-slate-500"><?php echo e($this->t('supply_empty')); ?></p>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</section>
<?php /**PATH C:\Users\kalap\Herd\Papirus\resources\views/partials/supply-requests.blade.php ENDPATH**/ ?>