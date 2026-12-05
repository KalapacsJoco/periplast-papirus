<div class="space-y-4">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($machineLogTab === 'warnings'): ?>
        <?php echo $__env->make('partials.equipment-issue-form', ['equipment' => 'machine'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php ($issues = $machine->issues->filter(fn ($issue) => $machineLogTab === 'warnings' ? in_array($issue->status, ['pending', 'dismissed'], true) : ! in_array($issue->status, ['pending', 'dismissed'], true))); ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $issues; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $issue): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <div <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'machine-issue-'.e($issue->id).''; ?>wire:key="machine-issue-<?php echo e($issue->id); ?>" class="rounded-lg border border-slate-200 p-4">
            <div class="flex flex-wrap justify-between gap-2 text-sm">
                <strong><?php echo e($this->t($issue->stops_production ? 'machine_issue_stopped' : 'machine_issue_warning')); ?> · <?php echo e($this->t('machine_issue_status_'.$issue->status)); ?></strong>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($issue->priority): ?><span><?php echo e($this->t('repair_priority_short')); ?>: <?php echo e($issue->priority); ?> · <?php echo e($this->t('repair_role_'.$issue->assigned_role)); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
            <p class="mt-1 text-xs text-slate-500"><?php echo e($this->t('signed_by')); ?>: <?php echo e($issue->reporter?->name ?? '-'); ?> · <?php echo e($issue->created_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i')); ?> · <?php echo e($issue->order?->order_number ?? '-'); ?></p>
            <p class="mt-2 whitespace-pre-wrap text-sm"><?php echo e($issue->description); ?></p>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($issue->status === 'dismissed'): ?>
                <p class="mt-1 text-xs text-slate-500"><?php echo e($this->t('requested_by')); ?>: <?php echo e($issue->requester?->name ?? '-'); ?></p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($issue->repair_description): ?>
                <p class="mt-2 whitespace-pre-wrap text-sm"><strong><?php echo e($this->t('repair_problem')); ?>:</strong> <?php echo e($issue->repair_description); ?></p>
                <p class="mt-1 text-xs text-slate-500"><?php echo e($this->t('requested_by')); ?>: <?php echo e($issue->requester?->name ?? '-'); ?></p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $issue->attempts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attempt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                <div class="mt-3 rounded-md bg-slate-50 p-3 text-sm">
                    <p class="font-semibold"><?php echo e($this->t('repair_work_done')); ?> · <?php echo e($attempt->repairer?->name ?? '-'); ?> · <?php echo e($this->t('repair_role_'.$attempt->assigned_role)); ?></p>
                    <p class="mt-1 whitespace-pre-wrap"><?php echo e($attempt->description); ?></p>
                    <p class="mt-1 text-slate-600"><?php echo e($this->t('repair_duration')); ?>: <?php echo e(intdiv($attempt->duration_minutes, 60)); ?> <?php echo e($this->t('repair_hours')); ?> <?php echo e($attempt->duration_minutes % 60); ?> <?php echo e($this->t('repair_minutes')); ?> · <?php echo e($attempt->repaired_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i')); ?></p>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($attempt->tested_at): ?>
                        <p class="mt-2 font-semibold"><?php echo e($this->t($attempt->test_passed ? 'repair_test_passed' : 'repair_test_failed')); ?> · <?php echo e($attempt->tester?->name ?? '-'); ?> · <?php echo e($attempt->tested_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i')); ?></p>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($attempt->test_note): ?><p class="whitespace-pre-wrap"><?php echo e($attempt->test_note); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($issue->status === 'pending' && $this->canManageMouldRepairs()): ?>
                <button type="button" wire:click="dismissMachineIssue(<?php echo e($issue->id); ?>)" wire:confirm="<?php echo e($this->t('warning_dismiss_confirm')); ?>" wire:loading.attr="disabled" class="mt-3 rounded-md bg-slate-600 px-3 py-2 text-sm font-bold text-white"><?php echo e($this->t('warning_dismiss')); ?></button>
                <form wire:submit="assignMachineRepair(<?php echo e($issue->id); ?>)" class="mt-3 grid gap-3 rounded-lg bg-slate-50 p-4 sm:grid-cols-2">
                    <h3 class="font-bold sm:col-span-2"><?php echo e($this->t('repair_new')); ?></h3>
                    <label class="text-sm font-semibold sm:col-span-2"><?php echo e($this->t('repair_problem')); ?>

                        <textarea wire:model="machineRepairDescriptions.<?php echo e($issue->id); ?>" maxlength="2000" required class="mt-1 w-full rounded-md border-slate-300"></textarea>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['machineRepairDescriptions.'.$issue->id];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </label>
                    <label class="text-sm font-semibold"><?php echo e($this->t('repair_priority')); ?>

                        <select wire:model="machineRepairPriorities.<?php echo e($issue->id); ?>" required class="mt-1 w-full rounded-md border-slate-300">
                            <option value=""><?php echo e($this->t('repair_select')); ?></option>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php for($priority = 1; $priority <= 5; $priority++): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?><option value="<?php echo e($priority); ?>"><?php echo e($priority); ?></option><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        </select>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['machineRepairPriorities.'.$issue->id];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </label>
                    <label class="text-sm font-semibold"><?php echo e($this->t('repair_assigned_role')); ?>

                        <select wire:model="machineRepairRoles.<?php echo e($issue->id); ?>" required class="mt-1 w-full rounded-md border-slate-300">
                            <option value=""><?php echo e($this->t('repair_select')); ?></option>
                            <option value="reparation"><?php echo e($this->t('repair_role_reparation')); ?></option>
                            <option value="maintenance"><?php echo e($this->t('repair_role_maintenance')); ?></option>
                        </select>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['machineRepairRoles.'.$issue->id];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </label>
                    <button type="submit" wire:loading.attr="disabled" class="w-fit rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white"><?php echo e($this->t('repair_submit')); ?></button>
                </form>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(in_array($issue->status, ['waiting', 'in_progress'], true) && $this->canWorkOnMouldRepair($issue->assigned_role)): ?>
                <button wire:click="setMachineRepairWorkStatus(<?php echo e($issue->id); ?>, '<?php echo e($issue->status === 'waiting' ? 'in_progress' : 'waiting'); ?>')" wire:loading.attr="disabled" class="mt-3 rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white"><?php echo e($this->t($issue->status === 'waiting' ? 'repair_start' : 'repair_wait')); ?></button>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($issue->status === 'in_progress'): ?>
                    <form wire:submit="finishMachineRepair(<?php echo e($issue->id); ?>)" class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="text-sm font-semibold sm:col-span-2"><?php echo e($this->t('repair_work_done')); ?>

                            <textarea wire:model="machineRepairWorkDescriptions.<?php echo e($issue->id); ?>" maxlength="2000" required class="mt-1 w-full rounded-md border-slate-300"></textarea>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['machineRepairWorkDescriptions.'.$issue->id];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </label>
                        <label class="text-sm font-semibold"><?php echo e($this->t('repair_hours')); ?>

                            <input wire:model="machineRepairHours.<?php echo e($issue->id); ?>" type="number" min="0" max="10000" required class="mt-1 w-full rounded-md border-slate-300">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['machineRepairHours.'.$issue->id];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </label>
                        <label class="text-sm font-semibold"><?php echo e($this->t('repair_minutes')); ?>

                            <input wire:model="machineRepairMinutes.<?php echo e($issue->id); ?>" type="number" min="0" max="59" required class="mt-1 w-full rounded-md border-slate-300">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['machineRepairMinutes.'.$issue->id];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </label>
                        <button type="submit" wire:loading.attr="disabled" class="w-fit rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white"><?php echo e($this->t('repair_finish')); ?></button>
                    </form>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($issue->status === 'awaiting_test' && $this->canTestMouldRepair()): ?>
                <div class="mt-4 space-y-3 rounded-md border border-amber-300 bg-amber-50 p-3">
                    <p class="text-sm font-semibold"><?php echo e($this->t('machine_repair_test_instruction')); ?></p>
                    <label class="block text-sm"><?php echo e($this->t('repair_test_note')); ?>

                        <textarea wire:model="machineRepairTestNotes.<?php echo e($issue->id); ?>" maxlength="2000" class="mt-1 w-full rounded-md border-slate-300"></textarea>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['machineRepairTestNotes.'.$issue->id];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </label>
                    <div class="flex flex-wrap gap-2">
                        <button wire:click="testMachineRepair(<?php echo e($issue->id); ?>, true)" wire:loading.attr="disabled" class="rounded-md bg-emerald-700 px-3 py-2 text-sm font-bold text-white"><?php echo e($this->t('repair_test_passed')); ?></button>
                        <button wire:click="testMachineRepair(<?php echo e($issue->id); ?>, false)" wire:loading.attr="disabled" class="rounded-md bg-red-700 px-3 py-2 text-sm font-bold text-white"><?php echo e($this->t('repair_test_failed')); ?></button>
                    </div>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($issue->status === 'failed' && $this->canManageMouldRepairs()): ?>
                <form wire:submit="reopenMachineRepair(<?php echo e($issue->id); ?>)" class="mt-4 flex flex-wrap items-end gap-3">
                    <label class="text-sm font-semibold"><?php echo e($this->t('repair_assigned_role')); ?>

                        <select wire:model="machineRepairReopenRoles.<?php echo e($issue->id); ?>" required class="mt-1 block rounded-md border-slate-300">
                            <option value=""><?php echo e($this->t('repair_select')); ?></option>
                            <option value="reparation"><?php echo e($this->t('repair_role_reparation')); ?></option>
                            <option value="maintenance"><?php echo e($this->t('repair_role_maintenance')); ?></option>
                        </select>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['machineRepairReopenRoles.'.$issue->id];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </label>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white"><?php echo e($this->t('repair_reopen')); ?></button>
                </form>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        <p class="text-sm text-slate-500"><?php echo e($this->t($machineLogTab === 'warnings' ? 'warning_none' : 'machine_repair_history_empty')); ?></p>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH C:\Users\kalap\Herd\Papirus\resources\views/partials/machine-log-issues.blade.php ENDPATH**/ ?>