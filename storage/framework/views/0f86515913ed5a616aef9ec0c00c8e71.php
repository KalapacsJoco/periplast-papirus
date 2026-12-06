<section wire:poll.15s class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-bold text-slate-900"><?php echo e($this->t('external_work_title')); ?></h2>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->canCreateExternalWorkRequest()): ?>
            <button type="button" wire:click="openExternalWorkForm" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white"><?php echo e($this->t('external_work_new')); ?></button>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $this->externalWorkRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $request): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <?php ($cardColor = match ($request->status) {
            'coordinator_review' => 'border-amber-300 bg-amber-50',
            'manager_review' => 'border-orange-300 bg-orange-50',
            'in_progress' => 'border-blue-300 bg-blue-50',
            'completed' => 'border-emerald-300 bg-emerald-50',
            default => 'border-slate-200 bg-white',
        }); ?>
        <article <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'external-work-'.e($request->id).''; ?>wire:key="external-work-<?php echo e($request->id); ?>" class="rounded-xl border p-5 shadow-sm <?php echo e($cardColor); ?>">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-bold">#<?php echo e($request->id); ?> · <?php echo e($this->t('external_work_status_'.$request->status)); ?></h3>
                <time class="text-xs text-slate-500"><?php echo e($request->created_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i')); ?></time>
            </div>
            <p class="mt-1 text-xs text-slate-500"><?php echo e($this->t('requested_by')); ?>: <?php echo e($request->requester?->name ?? '-'); ?></p>
            <p class="mt-3 whitespace-pre-wrap text-sm"><strong><?php echo e($this->t('external_work_asset')); ?>:</strong> <?php echo e($this->t('external_work_asset_'.$request->asset_type)); ?> · <?php echo e($request->machine?->name ?? $request->asset_name); ?></p>
            <p class="mt-1 text-sm"><strong><?php echo e($this->t('external_work_company')); ?>:</strong> <?php echo e($request->company); ?></p>
            <p class="mt-3 whitespace-pre-wrap text-sm"><strong><?php echo e($this->t('external_work_problem')); ?>:</strong> <?php echo e($request->description); ?></p>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($request->status === 'completed'): ?>
                <p class="mt-3 text-sm"><strong><?php echo e($this->t('external_work_visit_date')); ?>:</strong> <?php echo e($request->visit_date?->format('Y-m-d') ?? '-'); ?></p>
                <p class="mt-3 whitespace-pre-wrap text-sm"><strong><?php echo e($this->t('external_work_resolution')); ?>:</strong> <?php echo e($request->resolution); ?></p>
                <p class="mt-1 text-sm"><strong><?php echo e($this->t('external_work_duration')); ?>:</strong> <?php echo e($request->duration_minutes); ?> <?php echo e($this->t('repair_minutes')); ?></p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <div class="mt-4 flex flex-wrap gap-2">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->canForwardExternalWorkRequest($request)): ?>
                    <button type="button" wire:click="forwardExternalWorkRequest(<?php echo e($request->id); ?>)" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white"><?php echo e($this->t('external_work_forward')); ?></button>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->canStartExternalWorkRequest($request)): ?>
                    <button type="button" wire:click="startExternalWorkRequest(<?php echo e($request->id); ?>)" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white"><?php echo e($this->t('external_work_start')); ?></button>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->canResolveExternalWorkRequest($request)): ?>
                    <button type="button" wire:click="openExternalWorkResolution(<?php echo e($request->id); ?>)" class="rounded-md bg-emerald-700 px-3 py-2 text-sm font-bold text-white"><?php echo e($this->t('external_work_resolve')); ?></button>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
            <details class="mt-4 text-sm">
                <summary class="cursor-pointer font-semibold"><?php echo e($this->t('supply_history')); ?></summary>
                <ol class="mt-2 space-y-2">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $request->events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <li class="rounded-md bg-white/70 p-2">
                            <span class="font-semibold"><?php echo e($this->t('external_work_event_'.$event->action)); ?></span>
                            · <?php echo e($event->user?->name ?? '-'); ?> · <?php echo e($event->created_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i')); ?>

                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($event->note): ?><p class="whitespace-pre-wrap"><?php echo e($event->note); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </li>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </ol>
            </details>
        </article>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        <p class="rounded-xl bg-white p-6 text-sm text-slate-500"><?php echo e($this->t('external_work_empty')); ?></p>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h3 class="text-lg font-bold text-slate-900"><?php echo e($this->t('external_work_report')); ?></h3>
        <div class="grid gap-3 md:grid-cols-3">
            <label class="block text-sm font-semibold"><?php echo e($this->t('external_work_report_from')); ?>

                <input wire:model.live="externalWorkReportFrom" type="date" class="mt-1 w-full rounded-md border-slate-300">
            </label>
            <label class="block text-sm font-semibold"><?php echo e($this->t('external_work_report_to')); ?>

                <input wire:model.live="externalWorkReportTo" type="date" class="mt-1 w-full rounded-md border-slate-300">
            </label>
            <label class="block text-sm font-semibold"><?php echo e($this->t('external_work_report_company')); ?>

                <select wire:model.live="externalWorkReportCompany" class="mt-1 w-full rounded-md border-slate-300">
                    <option value=""><?php echo e($this->t('external_work_report_all_companies')); ?></option>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $this->externalWorkReportCompanies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $company): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <option value="<?php echo e($company); ?>"><?php echo e($company); ?></option>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </select>
            </label>
        </div>
        <?php ($reportRequests = $this->externalWorkReportRequests); ?>
        <p class="text-sm font-semibold text-slate-700">
            <?php echo e($this->t('external_work_report_summary', ['count' => $reportRequests->count(), 'minutes' => $reportRequests->sum('duration_minutes')])); ?>

        </p>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[800px] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                        <th class="px-3 py-2"><?php echo e($this->t('external_work_visit_date')); ?></th>
                        <th class="px-3 py-2"><?php echo e($this->t('external_work_company')); ?></th>
                        <th class="px-3 py-2"><?php echo e($this->t('external_work_asset')); ?></th>
                        <th class="px-3 py-2"><?php echo e($this->t('external_work_problem')); ?></th>
                        <th class="px-3 py-2"><?php echo e($this->t('external_work_resolution')); ?></th>
                        <th class="px-3 py-2"><?php echo e($this->t('external_work_duration')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $reportRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reportRequest): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <tr <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'external-work-report-'.e($reportRequest->id).''; ?>wire:key="external-work-report-<?php echo e($reportRequest->id); ?>" class="border-b border-slate-100 align-top">
                            <td class="whitespace-nowrap px-3 py-2"><?php echo e($reportRequest->visit_date->format('Y-m-d')); ?></td>
                            <td class="px-3 py-2"><?php echo e($reportRequest->company); ?></td>
                            <td class="px-3 py-2"><?php echo e($this->t('external_work_asset_'.$reportRequest->asset_type)); ?> · <?php echo e($reportRequest->machine?->name ?? $reportRequest->asset_name); ?></td>
                            <td class="whitespace-pre-wrap px-3 py-2"><?php echo e($reportRequest->description); ?></td>
                            <td class="whitespace-pre-wrap px-3 py-2"><?php echo e($reportRequest->resolution); ?></td>
                            <td class="whitespace-nowrap px-3 py-2"><?php echo e($reportRequest->duration_minutes); ?> <?php echo e($this->t('repair_minutes')); ?></td>
                        </tr>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        <tr><td colspan="6" class="px-3 py-4 text-slate-500"><?php echo e($this->t('external_work_report_empty')); ?></td></tr>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>
<?php /**PATH C:\Users\kalap\Herd\Papirus\resources\views/partials/external-work-requests.blade.php ENDPATH**/ ?>