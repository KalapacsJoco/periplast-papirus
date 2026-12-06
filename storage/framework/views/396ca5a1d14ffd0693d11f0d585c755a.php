<?php
use App\Auth\TabAuthentication;
use App\Enums\Role;
use App\Models\Color;
use App\Models\FacilityMaintenanceOccurrence;
use App\Models\FacilityMaintenancePlan;
use App\Models\ExternalWorkRequest;
use App\Models\Machine;
use App\Models\Mould;
use App\Models\Order;
use App\Models\Photo;
use App\Models\Product;
use App\Models\SpecialPermissionRequest;
use App\Models\SupplyRequest;
use App\Models\TodoItem;
use App\Models\User;
use App\Notifications\OrderWorkflowNotification;
use App\Notifications\SpecialPermissionNotification;
use App\Support\MouldRepairWorkflow;
use App\Support\MachineRepairWorkflow;
use App\Support\FacilityMaintenanceWorkflow;
use App\Support\ExternalWorkRequestWorkflow;
use App\Support\ColorUsageSynchronizer;
use App\Support\SupplyRequestWorkflow;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
?>

<div class="min-h-screen bg-slate-100 text-slate-700">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->guard()->guest()): ?>
        <div class="flex min-h-screen items-center justify-center p-4">
            <form wire:submit="login" class="w-full max-w-sm rounded-xl border-t-4 border-teal-600 bg-white p-6 shadow-lg sm:p-8">
                <img src="<?php echo e(asset('logo.png')); ?>" alt="Periplast" class="mx-auto h-24 w-auto">
                <h1 class="mt-3 text-center text-sm text-slate-500"><?php echo e($this->t('login_title')); ?></h1>
                <div class="mt-6 space-y-4">
                    <label class="block text-sm font-semibold"><?php echo e($this->t('email')); ?>

                        <input wire:model="email" type="email" autocomplete="username" autofocus class="mt-1 w-full rounded-md border-slate-300">
                    </label>
                    <label class="block text-sm font-semibold"><?php echo e($this->t('password')); ?>

                        <input wire:model="password" type="password" autocomplete="current-password" class="mt-1 w-full rounded-md border-slate-300">
                    </label>
                    <label class="flex items-center gap-2 text-sm"><input wire:model="remember" type="checkbox" class="rounded border-slate-300"> <?php echo e($this->t('remember_me')); ?></label>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-sm text-red-600"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-sm text-red-600"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
                <button type="submit" wire:loading.attr="disabled" class="mt-6 w-full rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white hover:bg-teal-800"><?php echo e($this->t('login')); ?></button>
                <div class="mt-4 flex justify-center">
                    <?php echo $__env->make('partials.language-switcher', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
            </form>
        </div>
    <?php else: ?>
    <header x-data="{ menuOpen: false }" x-init="new ResizeObserver(() => document.documentElement.style.setProperty('--header-h', $el.offsetHeight + 'px')).observe($el)" class="sticky top-0 z-40 border-b-4 border-teal-600 bg-white shadow-sm">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-2 sm:px-6">
            <div class="flex items-center gap-3">
                <button type="button" x-on:click="menuOpen = !menuOpen" x-bind:aria-expanded="menuOpen" aria-label="Menu" class="relative rounded-md border border-slate-300 p-2 text-slate-700 hover:bg-slate-100 md:hidden">
                    <svg x-show="! menuOpen" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="menuOpen" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->unreadNotificationCount > 0): ?>
                        <span class="absolute -right-1.5 -top-1.5 h-3 w-3 rounded-full bg-red-600 ring-2 ring-white"></span>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </button>
                <img src="<?php echo e(asset('logo.png')); ?>" alt="Periplast" class="h-10 w-auto sm:h-12">
                <span class="hidden text-sm font-semibold text-slate-500 lg:inline"><?php echo e($this->t('live_overview')); ?></span>
            </div>
            <div class="flex items-center gap-3">
                <?php echo $__env->make('partials.language-switcher', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <span class="hidden text-sm font-medium text-slate-600 md:inline"><?php echo e(auth()->user()->name); ?></span>
                <button wire:click="logout" class="rounded-md bg-slate-700 px-3 py-1.5 text-xs font-bold text-white hover:bg-slate-800"><?php echo e($this->t('logout')); ?></button>
            </div>
        </div>
        <nav wire:poll.15s class="border-t border-slate-100" aria-label="Main">
            <div x-bind:class="menuOpen ? 'flex' : 'hidden md:flex'" class="mx-auto max-w-7xl flex-col gap-1 px-2 py-2 md:flex-row md:overflow-x-auto md:py-0 sm:px-4">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['machines' => 'production', 'tasks' => 'tasks', 'orders' => 'orders', 'supply_requests' => 'supply_requests', 'notifications' => 'notifications', 'maintenance' => 'maintenance', 'calculators' => 'calculators', 'moulds' => 'moulds', 'products' => 'products', 'admin_tasks' => 'admin_tasks', 'help' => 'help']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tab => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->canViewTab($tab)): ?>
                    <button wire:click="selectTab('<?php echo e($tab); ?>')" x-on:click="menuOpen = false" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['shrink-0 whitespace-nowrap rounded-md px-4 py-3 text-left text-sm font-semibold transition md:rounded-none md:border-b-2', 'bg-teal-50 text-teal-700 md:border-teal-600 md:bg-transparent' => $activeTab === $tab, 'text-slate-600 hover:text-teal-700 md:border-transparent' => $activeTab !== $tab]); ?>">
                        <?php echo e($this->t($label)); ?>

                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($tab === 'admin_tasks' && $this->pendingSpecialPermissionCount > 0): ?>
                            <span class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-bold text-white"><?php echo e($this->pendingSpecialPermissionCount); ?></span>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($tab === 'notifications' && $this->unreadNotificationCount > 0): ?>
                            <span class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-bold text-white"><?php echo e($this->unreadNotificationCount); ?></span>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </button>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </div>
        </nav>
    </header>

    <main class="<?php echo \Illuminate\Support\Arr::toCssClasses([
        'mx-auto w-full max-w-none px-3 py-5 sm:px-5 sm:py-6' => $activeTab === 'machines',
        'mx-auto max-w-7xl px-4 py-5 sm:px-6 sm:py-6' => $activeTab !== 'machines',
    ]); ?>">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($flashMessage): ?>
            <div class="mb-5 flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                <?php echo e($flashMessage); ?>

                <button wire:click="$set('flashMessage', '')" class="font-bold" aria-label="<?php echo e($this->t('cancel')); ?>">&times;</button>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'machines'): ?>
            <nav class="mb-4 flex flex-wrap gap-2" aria-label="<?php echo e($this->t('production')); ?>">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['machines', 'peripherals', 'materials', 'colors']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <button
                        type="button"
                        wire:click="selectProductionSection('<?php echo e($section); ?>')"
                        class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                            'rounded-lg border px-4 py-2 text-sm font-semibold transition',
                            'border-teal-700 bg-teal-700 text-white' => $productionSection === $section,
                            'border-slate-200 bg-white text-slate-700 hover:border-teal-400 hover:bg-teal-50' => $productionSection !== $section,
                        ]); ?>"
                        aria-pressed="<?php echo e($productionSection === $section ? 'true' : 'false'); ?>"
                    ><?php echo e($this->t($section)); ?></button>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </nav>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'machines' && $productionSection === 'machines'): ?>
            <section wire:poll.15s>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <h1 class="text-2xl font-bold text-slate-900"><?php echo e($this->t('machines')); ?></h1>
                    <select wire:model.live="machineFilter" aria-label="<?php echo e($this->t('machine_status_label')); ?>" class="rounded-md border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="all"><?php echo e($this->t('all_machines')); ?></option>
                        <option value="active"><?php echo e($this->t('active_machines')); ?></option>
                        <option value="warning"><?php echo e($this->t('warning_machines')); ?></option>
                        <option value="stopped"><?php echo e($this->t('stopped_machines')); ?></option>
                        <option value="setup"><?php echo e($this->t('setup_machines')); ?></option>
                        <option value="idle"><?php echo e($this->t('idle_machines')); ?></option>
                    </select>
                </div>

                <div class="hidden xl:block">
                    <table class="w-full table-auto border-separate border-spacing-y-1.5 text-left text-[11px] leading-tight [&_td]:break-words [&_td]:px-1.5 [&_th]:px-1.5 [&_th]:align-bottom [&_th]:text-[10px]">
                        <thead class="text-slate-700">
                            <tr>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['machine_number', 'type', 'running_product', 'gross_weight', 'net_weight', 'order_number', 'product_code', 'required_quantity', 'current_quantity', 'yesterday_quantity_same_time', 'cavity_count', 'actual_cycle_time', 'utilization_last_24_hours', 'theoretical_daily_production', 'actual_production_last_24_hours', 'color_percentage', 'daily_color_consumption', 'next_activated_order', 'production_protocol']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $column): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                    <th style="top: var(--header-h, 7rem)" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['sticky z-30 bg-slate-200 py-2 shadow-[0_2px_0_0_rgb(241_245_249)]', 'rounded-l-md' => $loop->first, 'rounded-r-md' => $loop->last]); ?>" title="<?php echo e($this->t($column)); ?>"><?php echo e($this->t(in_array($column, ['type', 'gross_weight', 'net_weight', 'production_protocol'], true) ? $column : 'col_'.$column)); ?></th>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            </tr>
                        </thead>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $this->machines->filter(fn ($machine) => $this->machineMatchesFilter($machine, $machineFilter)); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $machine): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <?php ($metrics = $machine->productionMetrics()); ?>
                            <?php ($runningOrder = $metrics->currentOrder()); ?>
                            <?php ($order = $runningOrder ?? $metrics->lastClosedOrder()); ?>
                            <?php ($nextOrder = $metrics->nextActivatedOrder()); ?>
                            <?php ($state = $this->machineState($machine)); ?>
                            <?php ($requestedStatus = $runningOrder?->requested_status); ?>
                            <?php ($hasSpecialPermission = $runningOrder?->hasApprovedSpecialPermission() ?? false); ?>
                            <?php ($shownMachineStatus = $runningOrder && ($runningOrder->hasPendingSpecialPermission() || $runningOrder->specialPermissionPauseCauses() !== []) ? 'stopped' : $machine->status); ?>
                            <tbody <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'machine-'.e($machine->id).''; ?>wire:key="machine-<?php echo e($machine->id); ?>">
                                <tr class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                    'group cursor-pointer align-middle text-slate-800 transition-colors focus:outline-none [&>td:first-child]:border-l-4 [&>td]:transition-colors [&:hover>td]:border-teal-500 [&:hover>td]:bg-teal-100 [&:hover>td:first-child]:border-l-teal-600 [&:focus-visible>td]:border-teal-500 [&:focus-visible>td]:bg-teal-100',
                                    '[&>td]:bg-emerald-50 [&>td]:border-emerald-200 [&>td:first-child]:border-l-emerald-500' => $state === 'running',
                                    '[&>td]:bg-amber-50 [&>td]:border-amber-200 [&>td:first-child]:border-l-amber-500' => $state === 'warning',
                                    '[&>td]:bg-red-50' => $state === 'stopped' && $machine->status !== 'setup',
                                    '[&>td]:border-red-200 [&>td:first-child]:border-l-red-500' => $state === 'stopped' && $machine->status !== 'setup',
                                    '[&>td]:bg-blue-50' => $machine->status === 'setup',
                                    '[&>td]:border-blue-200 [&>td:first-child]:border-l-blue-500' => $machine->status === 'setup',
                                    '[&>td:first-child]:border-l-slate-300' => $state === 'idle',
                                    '[&>td]:bg-amber-100' => $requestedStatus === 'completed' && $machine->status !== 'setup',
                                    '[&>td]:border-amber-300 [&>td:first-child]:border-l-amber-600' => $requestedStatus === 'completed',
                                    '[&>td]:bg-rose-100' => $requestedStatus === 'interrupted' && $machine->status !== 'setup',
                                    '[&>td]:border-rose-300 [&>td:first-child]:border-l-rose-600' => $requestedStatus === 'interrupted',
                                    '[&>td]:!border-y-2 [&>td]:!border-red-600 [&>td:first-child]:!border-l-red-600 [&>td:last-child]:!border-r-2' => $runningOrder && $runningOrder->qm_approved_at === null && ! $hasSpecialPermission,
                                    '[&>td]:!border-y-2 [&>td]:!border-yellow-500 [&>td:first-child]:!border-l-yellow-500 [&>td:last-child]:!border-r-2' => $hasSpecialPermission,
                                ]); ?>" wire:click="toggleMachineRow(<?php echo e($machine->id); ?>)" wire:keydown.enter="toggleMachineRow(<?php echo e($machine->id); ?>)" role="button" tabindex="0" aria-expanded="<?php echo e($expandedMachineId === $machine->id ? 'true' : 'false'); ?>" title="<?php echo e($runningOrder && $runningOrder->qm_approved_at === null ? $this->t('quality_not_approved') : $this->t('open_details')); ?>">
                                    <td class="rounded-l-md border-y border-l border-slate-200 bg-white px-2 py-2 font-bold text-slate-900 group-hover:border-teal-500 group-hover:bg-teal-50"><?php echo e($machine->name); ?> <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($hasSpecialPermission): ?><span class="block text-yellow-800" title="<?php echo e($this->t('special_permission_active')); ?>"><?php echo e($this->t('special_permission')); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php echo e($machine->type); ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($runningOrder && $this->qualityCheckOverdue($runningOrder)): ?><span class="mr-1 inline-flex h-4 w-4 items-center justify-center rounded-full bg-amber-400 text-[10px] font-black text-white" title="<?php echo e($this->t('quality_check_overdue')); ?>" aria-label="<?php echo e($this->t('quality_check_overdue')); ?>">!</span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php echo e($order?->product?->name ?? '-'); ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order?->measured_gross_weight !== null): ?><span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['font-bold text-red-600' => $order->measuredDeviates('gross_weight')]); ?>" title="<?php echo e($this->t('theoretical')); ?>: <?php echo e($order?->gross_weight ?? '-'); ?>"><?php echo e($order->measured_gross_weight); ?></span><?php else: ?><span class="text-slate-400" title="<?php echo e($this->t('theoretical')); ?>"><?php echo e($order?->gross_weight ?? '-'); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order?->measured_net_weight !== null): ?><span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['font-bold text-red-600' => $order->measuredDeviates('net_weight')]); ?>" title="<?php echo e($this->t('theoretical')); ?>: <?php echo e($order?->net_weight ?? '-'); ?>"><?php echo e($order->measured_net_weight); ?></span><?php else: ?><span class="text-slate-400" title="<?php echo e($this->t('theoretical')); ?>"><?php echo e($order?->net_weight ?? '-'); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php echo e($order?->order_number ?? '-'); ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php echo e($order?->product?->code ?? '-'); ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php echo e($order ? number_format($order->quantity, 0, ',', ' ') : '-'); ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php echo e($order ? number_format($order->current_quantity, 0, ',', ' ') : '-'); ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php echo e($metrics->quantityAtYesterdaySameTime($order) ?? '-'); ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order?->mould?->hasClosedCavities()): ?><span class="font-bold text-red-600" title="<?php echo e($this->t('cavity_count')); ?>: <?php echo e($order->mould->cavity_count); ?>"><?php echo e($order->mould->active_cavityes); ?></span><?php else: ?><?php echo e($order?->mould?->cavity_count ?? '-'); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order?->measured_cycle_time !== null): ?><span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['font-bold text-red-600' => $order->measuredDeviates('cycle_time')]); ?>" title="<?php echo e($this->t('theoretical')); ?>: <?php echo e($order?->cycle_time === null ? '-' : number_format($order->cycle_time / 1000, 2, ',', ' ')); ?>"><?php echo e(number_format($order->measured_cycle_time / 1000, 2, ',', ' ')); ?></span><?php else: ?><span class="text-slate-400" title="<?php echo e($this->t('theoretical')); ?>"><?php echo e($order?->cycle_time === null ? '-' : number_format($order->cycle_time / 1000, 2, ',', ' ')); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php echo e(($utilization = $metrics->utilizationLast24Hours($order)) === null ? '-' : number_format($utilization, 1, ',', ' ').'%'); ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php echo e($metrics->theoreticalDailyProduction($order) ?? '-'); ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php echo e($metrics->producedLast24Hours() ?? '-'); ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order?->measured_color_percentage !== null): ?><span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['font-bold text-red-600' => $order->measuredDeviates('color_percentage')]); ?>" title="<?php echo e($this->t('theoretical')); ?>: <?php echo e($order?->color_percentage === null ? '-' : number_format((float) $order->color_percentage, 2, ',', ' ').'%'); ?>"><?php echo e(number_format((float) $order->measured_color_percentage, 2, ',', ' ')); ?>%</span><?php else: ?><span class="text-slate-400" title="<?php echo e($this->t('theoretical')); ?>"><?php echo e($order?->color_percentage === null ? '-' : number_format((float) $order->color_percentage, 2, ',', ' ').'%'); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50"><?php echo e(($colorConsumption = $metrics->dailyColorConsumptionKg($order)) === null ? '-' : number_format($colorConsumption, 3, ',', ' ')); ?></td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($nextOrder): ?>
                                            <span class="block font-semibold"><?php echo e($nextOrder->order_number); ?></span>
                                            <span class="block"><?php echo e($nextOrder->product?->name); ?></span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </td>
                                    <td class="rounded-r-md border-y border-r border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order): ?>
                                            <button wire:click.stop="openProductionProtocol(<?php echo e($order->id); ?>)" class="whitespace-nowrap rounded-md border border-slate-300 bg-white px-2 py-1 text-[11px] font-bold text-slate-700 hover:bg-slate-100"><?php echo e($this->t('production_protocol')); ?></button>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </td>
                                </tr>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($expandedMachineId === $machine->id && ($expanded = $this->expandedMachine)): ?>
                                    <tr <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'machine-expanded-'.e($machine->id).''; ?>wire:key="machine-expanded-<?php echo e($machine->id); ?>">
                                        <td colspan="19" class="p-0">
                                            <div x-data="{ show: false }" x-init="$nextTick(() => show = true)" x-show="show" x-cloak
                                                x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="-translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                                                class="rounded-md border border-teal-200 border-l-4 border-l-teal-600 bg-slate-50 p-4 shadow-inner">
                                                <div class="mb-3 flex items-center justify-between gap-3">
                                                    <h3 class="text-base font-bold text-slate-900"><?php echo e($expanded->name); ?> <span class="font-normal text-slate-500">· <?php echo e($expanded->type); ?></span></h3>
                                                    <button type="button" wire:click="toggleMachineRow(<?php echo e($machine->id); ?>)" class="rounded-md px-2.5 py-1 text-xl leading-none text-slate-500 hover:bg-slate-200 hover:text-slate-800" aria-label="<?php echo e($this->t('close')); ?>">&times;</button>
                                                </div>
                                                <?php echo $__env->make('partials.machine-detail-body', ['detail' => $expanded, 'inline' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tbody>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            <tbody>
                                <tr>
                                    <td colspan="19" class="rounded-md bg-white p-8 text-center text-slate-500"><?php echo e($this->t('no_machines')); ?></td>
                                </tr>
                            </tbody>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </table>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:hidden">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $this->machines->filter(fn ($machine) => $this->machineMatchesFilter($machine, $machineFilter)); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $machine): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <?php ($metrics = $machine->productionMetrics()); ?>
                        <?php ($runningOrder = $metrics->currentOrder()); ?>
                        <?php ($order = $runningOrder ?? $metrics->lastClosedOrder()); ?>
                        <?php ($state = $this->machineState($machine)); ?>
                        <?php ($requestedStatus = $runningOrder?->requested_status); ?>
                        <?php ($hasSpecialPermission = $runningOrder?->hasApprovedSpecialPermission() ?? false); ?>
                        <article <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'machine-card-'.e($machine->id).''; ?>wire:key="machine-card-<?php echo e($machine->id); ?>" wire:click="openMachineDetail(<?php echo e($machine->id); ?>)" wire:keydown.enter="openMachineDetail(<?php echo e($machine->id); ?>)" role="button" tabindex="0" title="<?php echo e($this->t('open_details')); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                            'cursor-pointer overflow-hidden rounded-xl border shadow-sm transition hover:border-teal-400 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-teal-600',
                            'border-emerald-300 bg-emerald-50' => $state === 'running',
                            'border-amber-300 bg-amber-50' => $state === 'warning',
                            'border-red-300' => $state === 'stopped' && $machine->status !== 'setup',
                            'bg-red-50' => $state === 'stopped' && $machine->status !== 'setup',
                            'border-blue-300' => $machine->status === 'setup',
                            'bg-blue-50' => $machine->status === 'setup',
                            'border-slate-200 bg-white' => $state === 'idle',
                            'border-amber-400' => $requestedStatus === 'completed',
                            'bg-amber-100' => $requestedStatus === 'completed' && $machine->status !== 'setup',
                            'border-rose-400' => $requestedStatus === 'interrupted',
                            'bg-rose-100' => $requestedStatus === 'interrupted' && $machine->status !== 'setup',
                            'border-2 !border-red-600' => $runningOrder && $runningOrder->qm_approved_at === null && ! $hasSpecialPermission,
                            'border-2 !border-yellow-500' => $hasSpecialPermission,
                        ]); ?>">
                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-5">
                                <div>
                                    <h2 class="text-lg font-bold text-slate-900"><?php echo e($machine->name); ?></h2>
                                    <p class="text-sm text-slate-500"><?php echo e($machine->type); ?></p>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($hasSpecialPermission): ?><p class="text-xs font-bold text-yellow-800"><?php echo e($this->t('special_permission_active')); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-full px-2.5 py-1 text-xs font-bold', $this->statusClass($shownMachineStatus)]); ?>"><?php echo e($this->statusLabel($shownMachineStatus)); ?></span>
                                </div>
                            </div>
                            <div class="p-5">
                                <dl class="grid grid-cols-2 gap-3 text-sm">
                                    <div><dt class="text-slate-500"><?php echo e($this->t('machine_status_label')); ?></dt><dd class="mt-0.5"><span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['inline-block rounded-full px-2.5 py-0.5 text-xs font-bold', $this->statusClass($shownMachineStatus)]); ?>"><?php echo e($shownMachineStatus === 'active' ? $this->t('good') : $this->statusLabel($shownMachineStatus)); ?></span><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($machine->problem_description && $machine->status !== 'active'): ?><p class="mt-1 break-words text-xs text-slate-700"><?php echo e($machine->problem_description); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></dd></div>
                                    <div><dt class="text-slate-500"><?php echo e($this->t('mould_status_label')); ?></dt><dd class="mt-0.5"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order?->mould): ?><span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['inline-block rounded-full px-2.5 py-0.5 text-xs font-bold', $this->statusClass($order->mould->status)]); ?>"><?php echo e($order->mould->status === 'active' ? $this->t('good') : $this->statusLabel($order->mould->status)); ?></span><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->mould->problem_description && $order->mould->status !== 'active'): ?><p class="mt-1 break-words text-xs text-slate-700"><?php echo e($order->mould->problem_description); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?> <?php else: ?><span class="font-semibold">-</span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></dd></div>
                                </dl>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order): ?>
                                    <div class="mt-5 rounded-lg border border-teal-100 bg-teal-50 p-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <p class="font-bold text-teal-950"><?php echo e($this->t($runningOrder ? 'current_order' : 'last_order')); ?></p>
                                                <p class="text-sm text-teal-800"><?php echo e($order->order_number); ?> · <?php echo e($order->product?->name ?? $this->t('no_products')); ?></p>
                                            </div>
                                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($runningOrder && $this->canManageOrders() && $this->shouldShowManageOrder($runningOrder)): ?>
                                                <button wire:click.stop="openOrderModal(<?php echo e($order->id); ?>)" class="rounded-md bg-teal-700 px-3 py-1.5 text-xs font-bold text-white hover:bg-teal-800"><?php echo e($this->t('manage')); ?></button>
                                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                        </div>
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! $runningOrder): ?>
                                            <p class="mt-2 text-xs font-semibold text-slate-600"><?php echo e($this->t('status')); ?>: <?php echo e($this->statusLabel($order->status)); ?></p>
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                        <div class="mt-4 flex justify-between text-sm"><span><?php echo e($this->t('current_quantity')); ?></span><strong><?php echo e($order->current_quantity); ?> / <?php echo e($order->quantity); ?> db</strong></div>
                                        <?php echo $__env->make('partials.production-progress-bar', ['order' => $order], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                        <div class="mt-4 flex flex-wrap gap-2">
                                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-full px-2.5 py-1 text-xs font-bold', $this->statusClass($this->qualityStatus($order))]); ?>">
                                                <?php echo e($this->t('quality')); ?>: <?php echo e($this->statusLabel($this->qualityStatus($order))); ?>

                                            </span>
                                            <?php ($lastQualityCheck = $this->lastQualityCheckAt($order)); ?>
                                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-full px-2.5 py-1 text-xs font-bold', 'bg-red-100 text-red-800' => $this->qualityCheckOverdue($order), 'bg-slate-100 text-slate-700' => ! $this->qualityCheckOverdue($order)]); ?>">
                                                <?php echo e($lastQualityCheck ? $this->t('last_quality_check_at', ['time' => $lastQualityCheck->copy()->timezone(config('app.display_timezone'))->format('Y-m-d H:i:s')]) : $this->t('no_quality_check_yet')); ?>

                                            </span>
                                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($runningOrder && $this->qualityCheckOverdue($runningOrder)): ?>
                                                <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-bold text-red-800"><?php echo e($this->t('quality_check_overdue')); ?></span>
                                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($runningOrder && $this->canCheckQuality()): ?>
                                                <button wire:click.stop="openQualityModal(<?php echo e($order->id); ?>)" class="rounded-md border border-teal-300 bg-white px-3 py-1 text-xs font-bold text-teal-800 hover:bg-teal-100"><?php echo e($this->t($this->isColorCheckOnly() ? 'color_check' : 'quality_check')); ?></button>
                                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                            <button wire:click.stop="openProductionProtocol(<?php echo e($order->id); ?>)" class="rounded-md border border-slate-300 bg-white px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100"><?php echo e($this->t('production_protocol')); ?></button>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <p class="mt-5 rounded-lg bg-slate-50 p-4 text-sm text-slate-500"><?php echo e($this->t('no_running_order')); ?></p>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </div>
                        </article>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        <p class="rounded-xl bg-white p-8 text-center text-slate-500 sm:col-span-2"><?php echo e($this->t('no_machines')); ?></p>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>

            </section>
        <?php elseif($activeTab === 'machines' && $productionSection === 'colors'): ?>
            <?php echo $__env->make('partials.production-colors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php elseif($activeTab === 'machines'): ?>
            <section>
                <h1 class="text-2xl font-bold text-slate-900"><?php echo e($this->t($productionSection)); ?></h1>
            </section>
        <?php elseif($activeTab === 'notifications'): ?>
            <section wire:poll.15s class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h1 class="text-2xl font-bold text-slate-900"><?php echo e($this->t('notifications')); ?></h1>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->unreadNotificationCount > 0): ?>
                        <button wire:click="markNotificationsRead" class="text-sm font-semibold text-teal-700 hover:text-teal-900"><?php echo e($this->t('mark_notifications_read')); ?></button>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
                <ul class="mt-4 space-y-2">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $this->notifications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $notification): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <li class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-md px-3 py-2 text-sm', 'bg-teal-50 text-teal-900' => ! $notification->read_at, 'bg-slate-50 text-slate-600' => $notification->read_at]); ?>">
                            <?php echo e($this->notificationText($notification->data)); ?>

                            <span class="ml-2 text-xs text-slate-400"><?php echo e($notification->created_at->diffForHumans()); ?></span>
                        </li>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        <li class="text-sm text-slate-500"><?php echo e($this->t('no_notifications')); ?></li>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </ul>
            </section>
        <?php elseif($activeTab === 'admin_tasks' && Auth::user()?->role === \App\Enums\Role::Admin): ?>
            <section wire:poll.15s class="space-y-4">
                <h1 class="text-2xl font-bold text-slate-900"><?php echo e($this->t('admin_tasks')); ?></h1>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $this->specialPermissionRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $specialRequest): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <article <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'special-request-'.e($specialRequest->id).''; ?>wire:key="special-request-<?php echo e($specialRequest->id); ?>" class="rounded-xl border border-orange-300 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-lg font-bold"><?php echo e($this->t('special_permission')); ?>: <?php echo e($specialRequest->product?->name); ?></h2>
                            <time class="text-xs text-slate-500"><?php echo e($specialRequest->created_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i')); ?></time>
                        </div>
                        <p class="mt-1 text-sm text-slate-600">
                            <?php echo e($this->t('requested_by')); ?>: <?php echo e($specialRequest->requester?->name); ?>

                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($specialRequest->order): ?>
                                · <?php echo e($specialRequest->order->order_number); ?> · <?php echo e($specialRequest->order->machine?->name); ?>

                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </p>
                        <p class="mt-3 whitespace-pre-wrap text-sm"><?php echo e($specialRequest->reason); ?></p>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($specialRequest->photos->isNotEmpty()): ?>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $specialRequest->photos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $photo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                    <a href="<?php echo e($photo->url()); ?>" target="_blank" rel="noopener"><img src="<?php echo e($photo->url()); ?>" alt="<?php echo e($photo->original_name); ?>" class="h-24 w-24 rounded-md border border-slate-200 object-cover"></a>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            </div>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <label class="mt-4 block text-sm font-semibold"><?php echo e($this->t('decision_note')); ?>

                            <input wire:model="decisionNotes.<?php echo e($specialRequest->id); ?>" type="text" maxlength="500" class="mt-1 w-full rounded-md border-slate-300">
                        </label>
                        <div class="mt-3 flex gap-3">
                            <button wire:click="decideSpecialPermission(<?php echo e($specialRequest->id); ?>, true)" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700"><?php echo e($this->t('approve')); ?></button>
                            <button wire:click="decideSpecialPermission(<?php echo e($specialRequest->id); ?>, false)" class="rounded-md bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700"><?php echo e($this->t('reject')); ?></button>
                        </div>
                    </article>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    <p class="rounded-xl bg-white p-6 text-sm text-slate-500"><?php echo e($this->t('no_special_requests')); ?></p>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </section>
        <?php elseif($activeTab === 'supply_requests' && $this->canViewTab('supply_requests')): ?>
            <section class="space-y-5">
                <h1 class="text-2xl font-bold text-slate-900"><?php echo e($this->t('supply_requests')); ?></h1>
                <nav class="flex flex-wrap gap-2" aria-label="<?php echo e($this->t('supply_requests')); ?>">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['parts', 'external']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <button type="button" wire:click="selectSupplySection('<?php echo e($section); ?>')" class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                            'rounded-lg border px-4 py-2 text-sm font-semibold transition',
                            'border-teal-700 bg-teal-700 text-white' => $supplySection === $section,
                            'border-slate-200 bg-white text-slate-700 hover:border-teal-400 hover:bg-teal-50' => $supplySection !== $section,
                        ]); ?>" aria-pressed="<?php echo e($supplySection === $section ? 'true' : 'false'); ?>"><?php echo e($this->t('supply_section_'.$section)); ?></button>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </nav>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($supplySection === 'parts'): ?>
                    <?php echo $__env->make('partials.supply-requests', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php else: ?>
                    <?php echo $__env->make('partials.external-work-requests', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </section>
        <?php elseif($activeTab === 'maintenance'): ?>
            <section>
                <h1 class="mb-5 text-2xl font-bold text-slate-900"><?php echo e($this->t('maintenance')); ?></h1>
                <nav class="mb-4 flex flex-wrap gap-2" aria-label="<?php echo e($this->t('maintenance')); ?>">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['facility', 'machine', 'mould']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <button type="button" wire:click="selectMaintenanceSection('<?php echo e($section); ?>')" class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                            'rounded-lg border px-4 py-2 text-sm font-semibold transition',
                            'border-teal-700 bg-teal-700 text-white' => $maintenanceSection === $section,
                            'border-slate-200 bg-white text-slate-700 hover:border-teal-400 hover:bg-teal-50' => $maintenanceSection !== $section,
                        ]); ?>" aria-pressed="<?php echo e($maintenanceSection === $section ? 'true' : 'false'); ?>"><?php echo e($this->t('maintenance_section_'.$section)); ?></button>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </nav>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($maintenanceSection === 'facility'): ?>
                    <?php echo $__env->make('partials.facility-maintenance', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php else: ?>
                    <p class="rounded-xl bg-white p-6 text-sm text-slate-500"><?php echo e($this->t('log_placeholder')); ?></p>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </section>
        <?php elseif($activeTab === 'help'): ?>
            <section class="space-y-4">
                <h1 class="text-2xl font-bold text-slate-900"><?php echo e($this->t('help')); ?></h1>
                <nav class="flex flex-wrap gap-2" aria-label="<?php echo e($this->t('help')); ?>">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['about', 'todo']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <button type="button" wire:click="selectHelpSection('<?php echo e($section); ?>')" class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                            'rounded-lg border px-4 py-2 text-sm font-semibold transition',
                            'border-teal-700 bg-teal-700 text-white' => $helpSection === $section,
                            'border-slate-200 bg-white text-slate-700 hover:border-teal-400 hover:bg-teal-50' => $helpSection !== $section,
                        ]); ?>" aria-pressed="<?php echo e($helpSection === $section ? 'true' : 'false'); ?>"><?php echo e($this->t('help_section_'.$section)); ?></button>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </nav>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($helpSection === 'about'): ?>
                    <p class="text-sm text-slate-600"><?php echo e($this->t('help_intro')); ?></p>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = trans('dashboard.help_sections', [], $locale); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            <h2 class="text-lg font-bold text-slate-900"><?php echo e($section['title']); ?></h2>
                            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-relaxed text-slate-700">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $section['items']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                    <li><?php echo e($item); ?></li>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            </ul>
                        </article>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                <?php else: ?>
                    <?php echo $__env->make('partials.help-todo', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </section>
        <?php elseif($activeTab === 'calculators'): ?>
            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <h1 class="mb-5 text-2xl font-bold text-slate-900"><?php echo e($this->t('calculators')); ?></h1>
                <button wire:click="openCalculator" class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-left text-sm font-bold text-slate-800 hover:border-teal-400 hover:bg-teal-50"><?php echo e($this->t('production_time_calculator')); ?></button>
            </section>
        <?php elseif($activeTab === 'tasks'): ?>
            <section>
                <h1 class="mb-5 text-2xl font-bold text-slate-900"><?php echo e($this->t('tasks')); ?></h1>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->canDo(\App\Enums\Role::ASSIGN_ORDER)): ?>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h2 class="text-lg font-bold"><?php echo e($this->t('assignments')); ?></h2>
                        <div class="mt-4 grid gap-3 md:grid-cols-2">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $this->ordersForAssignment; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <div <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'assignment-'.e($order->id).''; ?>wire:key="assignment-<?php echo e($order->id); ?>" class="rounded-lg bg-slate-50 p-4">
                                    <p class="font-semibold"><?php echo e($order->order_number); ?></p>
                                    <p class="text-sm text-slate-500"><?php echo e($order->machine?->name); ?> · <?php echo e($order->product?->name); ?></p>
                                    <p class="mt-1 text-sm"><?php echo e($this->t('status')); ?>: <?php echo e($this->statusLabel($order->status)); ?></p>
                                    <label class="mt-3 block text-sm font-semibold"><?php echo e($this->t('operator')); ?>

                                        <select wire:change="assignOperator(<?php echo e($order->id); ?>, $event.target.value)" class="mt-1 w-full rounded-md border-slate-300">
                                            <option value=""><?php echo e($this->t('select_operator')); ?></option>
                                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $this->operators; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $operator): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                                <option value="<?php echo e($operator->id); ?>" <?php if($order->assigned_operator_id === $operator->id): echo 'selected'; endif; ?>><?php echo e($operator->name); ?></option>
                                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                        </select>
                                    </label>
                                </div>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                <p class="text-sm text-slate-500 md:col-span-2"><?php echo e($this->t('no_orders_to_assign')); ?></p>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->canDo(\App\Enums\Role::CHECK_COLOR)): ?>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h2 class="text-lg font-bold"><?php echo e($this->t('my_assignments')); ?></h2>
                        <div class="mt-4 grid gap-3 md:grid-cols-2">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $this->ordersForMyTasks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <div <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'my-assignment-'.e($order->id).''; ?>wire:key="my-assignment-<?php echo e($order->id); ?>" class="rounded-lg bg-slate-50 p-4">
                                    <p class="font-semibold"><?php echo e($order->order_number); ?></p>
                                    <p class="text-sm text-slate-500"><?php echo e($order->machine?->name); ?> · <?php echo e($order->product?->name); ?></p>
                                    <p class="mt-2 text-sm"><?php echo e($this->t('status')); ?>: <?php echo e($this->statusLabel($order->status)); ?></p>
                                    <p class="mt-1 text-sm"><?php echo e($this->t('current_quantity')); ?>: <?php echo e($order->current_quantity); ?> / <?php echo e($order->quantity); ?></p>
                                    <button wire:click="startAssignedTask(<?php echo e($order->id); ?>)" class="mt-3 rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white hover:bg-teal-800"><?php echo e($this->t('start_task')); ?></button>
                                </div>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                <p class="text-sm text-slate-500 md:col-span-2"><?php echo e($this->t('no_assignments')); ?></p>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </section>
        <?php elseif($activeTab === 'orders'): ?>
            <section>
                <h1 class="mb-5 text-2xl font-bold text-slate-900"><?php echo e($this->t('orders')); ?></h1>
                <nav class="mb-4 flex flex-wrap gap-2" aria-label="<?php echo e($this->t('orders')); ?>">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['active', 'interrupted', 'waiting', 'completed']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <button
                            type="button"
                            wire:click="selectOrderGroup('<?php echo e($group); ?>')"
                            class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'rounded-lg border px-4 py-2 text-sm font-semibold transition',
                                'border-teal-700 bg-teal-700 text-white' => $orderGroup === $group,
                                'border-slate-200 bg-white text-slate-700 hover:border-teal-400 hover:bg-teal-50' => $orderGroup !== $group,
                            ]); ?>"
                            aria-pressed="<?php echo e($orderGroup === $group ? 'true' : 'false'); ?>"
                        >
                            <?php echo e($this->t('order_group_'.$group)); ?>

                            <span class="ml-1 rounded-full px-1.5 py-0.5 text-xs <?php echo e($orderGroup === $group ? 'bg-white/20' : 'bg-slate-100'); ?>"><?php echo e($this->ordersForViewingByStatus[$group]->count()); ?></span>
                        </button>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </nav>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold"><?php echo e($this->t('order_group_'.$orderGroup)); ?></h2>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700"><?php echo e($this->ordersForViewingByStatus[$orderGroup]->count()); ?></span>
                    </div>
                    <div class="mt-4 grid gap-3 md:grid-cols-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $this->ordersForViewingByStatus[$orderGroup]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <div <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'order-'.e($order->id).''; ?>wire:key="order-<?php echo e($order->id); ?>" class="flex items-start justify-between gap-3 rounded-lg bg-slate-50 p-4">
                                <div>
                                    <p class="font-semibold"><?php echo e($order->order_number); ?></p>
                                    <p class="text-sm text-slate-500"><?php echo e($order->machine?->name); ?> · <?php echo e($order->product?->name); ?></p>
                                    <p class="text-sm text-slate-600"><?php echo e($this->t('status')); ?>: <?php echo e($this->statusLabel($order->status)); ?></p>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->requested_status): ?>
                                        <p class="mt-1 text-sm font-semibold text-amber-800"><?php echo e($this->t($order->requested_status === 'completed' ? 'completion_requested' : 'interruption_requested')); ?></p>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->assignedOperator): ?>
                                        <p class="text-sm text-slate-600"><?php echo e($this->t('operator')); ?>: <?php echo e($order->assignedOperator->name); ?></p>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>
                                <div class="flex shrink-0 flex-col gap-2">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->canDo(\App\Enums\Role::ACTIVATE_ORDER) && in_array($order->status, ['waiting', 'paused', 'interrupted'], true)): ?>
                                        <button wire:click="activateOrder(<?php echo e($order->id); ?>)" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white hover:bg-teal-800"><?php echo e($this->t($order->status === 'paused' ? 'resume' : 'activate')); ?></button>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($orderGroup === 'active' && $this->canManageOrders() && $this->shouldShowManageOrder($order)): ?>
                                        <button wire:click="openOrderModal(<?php echo e($order->id); ?>)" class="rounded-md bg-amber-700 px-3 py-2 text-sm font-bold text-white hover:bg-amber-800"><?php echo e($this->t($order->requested_status ? 'execute_order_action' : 'manage')); ?></button>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    <button wire:click="openProductionProtocol(<?php echo e($order->id); ?>)" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100"><?php echo e($this->t('production_protocol')); ?></button>
                                </div>
                            </div>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            <p class="text-sm text-slate-500 md:col-span-2"><?php echo e($this->t('no_orders_in_group')); ?></p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>
            </section>
        <?php elseif($activeTab === 'moulds'): ?>
            <section>
                <h1 class="mb-5 text-2xl font-bold text-slate-900"><?php echo e($this->t('moulds')); ?></h1>
                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $this->moulds; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mould): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <article <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'mould-'.e($mould->id).''; ?>wire:key="mould-<?php echo e($mould->id); ?>" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="flex justify-between gap-3"><h2 class="font-bold text-slate-900"><?php echo e($mould->name); ?></h2><span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-full px-2.5 py-1 text-xs font-bold', $this->statusClass($mould->status)]); ?>"><?php echo e($this->statusLabel($mould->status)); ?></span></div>
                            <dl class="mt-4 space-y-2 text-sm"><div class="flex justify-between"><dt class="text-slate-500"><?php echo e($this->t('number')); ?></dt><dd><?php echo e($mould->number); ?></dd></div><div class="flex justify-between"><dt class="text-slate-500"><?php echo e($this->t('cavity_count')); ?></dt><dd><?php echo e($mould->cavity_count ?? '-'); ?></dd></div><div class="flex justify-between"><dt class="text-slate-500"><?php echo e($this->t('opening')); ?></dt><dd><?php echo e($mould->open_mm ?? '-'); ?> mm</dd></div></dl>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mould->products->isNotEmpty()): ?><p class="mt-4 text-sm text-slate-600"><strong><?php echo e($this->t('product')); ?>:</strong> <?php echo e($mould->products->pluck('name')->join(', ')); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mould->problem_description): ?><p class="mt-3 text-sm text-red-700"><?php echo e($mould->problem_description); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </article>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        <p class="rounded-xl bg-white p-8 text-center text-slate-500 md:col-span-2 xl:col-span-3"><?php echo e($this->t('no_moulds')); ?></p>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </section>
        <?php else: ?>
            <section>
                <h1 class="mb-5 text-2xl font-bold text-slate-900"><?php echo e($this->t('products')); ?></h1>
                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $this->products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <article <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'product-'.e($product->id).''; ?>wire:key="product-<?php echo e($product->id); ?>" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            <h2 class="font-bold text-slate-900"><?php echo e($product->name); ?></h2><p class="mt-1 text-sm text-slate-500"><?php echo e($product->code); ?></p>
                            <dl class="mt-4 space-y-2 text-sm"><div><dt class="text-slate-500"><?php echo e($this->t('material')); ?></dt><dd class="font-medium"><?php echo e($product->material?->name ?? '-'); ?> <?php echo e($product->material?->code ? '('.$product->material->code.')' : ''); ?></dd></div><div><dt class="text-slate-500"><?php echo e($this->t('color')); ?></dt><dd class="font-medium"><?php echo e($product->color?->name ?? '-'); ?> <?php echo e($product->color?->code ? '('.$product->color->code.')' : ''); ?></dd></div><div><dt class="text-slate-500"><?php echo e($this->t('additives')); ?></dt><dd class="font-medium"><?php echo e($product->additives->pluck('name')->join(', ') ?: '-'); ?></dd></div><div><dt class="text-slate-500"><?php echo e($this->t('compatible_moulds')); ?></dt><dd class="font-medium"><?php echo e($product->moulds->pluck('name')->join(', ') ?: '-'); ?></dd></div></dl>
                        </article>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        <p class="rounded-xl bg-white p-8 text-center text-slate-500 md:col-span-2 xl:col-span-3"><?php echo e($this->t('no_products')); ?></p>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </section>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </main>

    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($showSupplyModal): ?>
        <?php echo $__env->make('partials.supply-request-form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($showExternalWorkForm): ?>
        <?php echo $__env->make('partials.external-work-form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($showSupplySourceModal): ?>
        <?php echo $__env->make('partials.supply-source-form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mouldRepairLogId && ($logMould = $this->mouldRepairLog)): ?>
        <div <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'mould-repair-log-'.e($logMould->id).''; ?>wire:key="mould-repair-log-<?php echo e($logMould->id); ?>" wire:click.self="closeMouldRepairLog" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4">
            <section wire:poll.15s role="dialog" aria-modal="true" aria-labelledby="mould-repair-log-title" class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-start justify-between gap-3 border-b-4 border-teal-600 px-5 py-4">
                    <div>
                        <h2 id="mould-repair-log-title" class="text-xl font-bold text-slate-900"><?php echo e($this->t('mould_log')); ?></h2>
                        <p class="text-sm text-slate-500"><?php echo e($logMould->name); ?> (<?php echo e($logMould->number); ?>)</p>
                    </div>
                    <button type="button" wire:click="closeMouldRepairLog" class="rounded-md px-3 py-1 text-2xl leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-800" aria-label="<?php echo e($this->t('close')); ?>">&times;</button>
                </div>
                <?php echo $__env->make('partials.log-tabs', ['selectAction' => 'selectMouldLogTab', 'currentTab' => $mouldLogTab], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <div class="overflow-y-auto p-5">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mouldLogTab === 'warnings'): ?>
                        <?php echo $__env->make('partials.mould-log-warnings', ['mould' => $logMould], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php elseif($mouldLogTab === 'maintenance'): ?>
                        <p class="text-sm text-slate-500"><?php echo e($this->t('log_placeholder')); ?></p>
                    <?php elseif($mouldLogTab === 'notes'): ?>
                        <?php echo $__env->make('partials.mould-log-notes', ['mould' => $logMould], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php else: ?>
                        <?php echo $__env->make('partials.mould-log-repairs', ['mould' => $logMould], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </section>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($machineLogId && ($logMachine = $this->machineLog)): ?>
        <div <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'machine-log-'.e($logMachine->id).''; ?>wire:key="machine-log-<?php echo e($logMachine->id); ?>" wire:click.self="closeMachineLog" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4">
            <section wire:poll.15s role="dialog" aria-modal="true" aria-labelledby="machine-log-title" class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-start justify-between gap-3 border-b-4 border-teal-600 px-5 py-4">
                    <div>
                        <h2 id="machine-log-title" class="text-xl font-bold text-slate-900"><?php echo e($this->t('machine_log')); ?></h2>
                        <p class="text-sm text-slate-500"><?php echo e($logMachine->name); ?></p>
                    </div>
                    <button type="button" wire:click="closeMachineLog" class="rounded-md px-3 py-1 text-2xl leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-800" aria-label="<?php echo e($this->t('close')); ?>">&times;</button>
                </div>
                <?php echo $__env->make('partials.log-tabs', ['selectAction' => 'selectMachineLogTab', 'currentTab' => $machineLogTab], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <div class="overflow-y-auto p-5">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(in_array($machineLogTab, ['repairs', 'warnings'], true)): ?>
                        <?php echo $__env->make('partials.machine-log-issues', ['machine' => $logMachine], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php else: ?>
                        <p class="text-sm text-slate-500"><?php echo e($this->t('log_placeholder')); ?></p>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </section>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($detailMachineId && ($detail = $this->detailMachine)): ?>
        <div <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'machine-detail-'.e($detail->id).''; ?>wire:key="machine-detail-<?php echo e($detail->id); ?>" wire:click.self="closeMachineDetail" class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/50 sm:items-center sm:p-4">
            <div class="flex max-h-[95vh] w-full max-w-3xl flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl sm:rounded-xl">
                <div class="flex items-start justify-between gap-3 border-b-4 border-teal-600 px-5 py-4">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900"><?php echo e($detail->name); ?></h2>
                        <p class="text-sm text-slate-500"><?php echo e($detail->type); ?></p>
                    </div>
                    <button wire:click="closeMachineDetail" class="rounded-md px-3 py-1 text-2xl leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-800" aria-label="<?php echo e($this->t('close')); ?>">&times;</button>
                </div>

                <div class="space-y-4 overflow-y-auto p-4 sm:p-5">
                    <?php echo $__env->make('partials.machine-detail-body', ['detail' => $detail], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($showCalculatorModal): ?>
        <?php ($calcProduct = $calcProductId ? $this->products->firstWhere('id', $calcProductId) : null); ?>
        <?php ($calcMinutes = $this->calculatedProductionMinutes()); ?>
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4">
            <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl bg-white p-5 shadow-xl sm:p-6">
                <h2 class="text-xl font-bold"><?php echo e($this->t('production_time_calculator')); ?></h2>
                <div class="mt-5 grid gap-4">
                    <label class="text-sm font-semibold"><?php echo e($this->t('product')); ?>

                        <select wire:model.live="calcProductId" class="mt-1 w-full rounded-md border-slate-300">
                            <option value=""><?php echo e($this->t('select_product')); ?></option>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $this->products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <option value="<?php echo e($product->id); ?>"><?php echo e($product->name); ?> (<?php echo e($product->code); ?>)</option>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        </select>
                    </label>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($calcProduct): ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($calcProduct->moulds->count() > 1): ?>
                            <label class="text-sm font-semibold"><?php echo e($this->t('select_mould')); ?>

                                <select wire:model.live="calcMouldId" class="mt-1 w-full rounded-md border-slate-300">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $calcProduct->moulds; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mould): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                        <option value="<?php echo e($mould->id); ?>"><?php echo e($mould->name); ?> (<?php echo e($mould->number); ?>)</option>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                </select>
                            </label>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="text-sm font-semibold"><?php echo e($this->t('cavity_count')); ?><input wire:model.live.debounce.400ms="calcCavities" type="number" min="1" class="mt-1 w-full rounded-md border-slate-300"></label>
                            <label class="text-sm font-semibold"><?php echo e($this->t('cycle_time_seconds')); ?><input wire:model.live.debounce.400ms="calcCycleSeconds" type="number" min="0" step="0.01" class="mt-1 w-full rounded-md border-slate-300"></label>
                        </div>
                        <p class="-mt-2 text-xs text-slate-500"><?php echo e($this->t('calc_not_saved_hint')); ?></p>
                        <label class="text-sm font-semibold"><?php echo e($this->t('production_quantity')); ?><input wire:model.live.debounce.400ms="calcQuantity" type="number" min="1" class="mt-1 w-full rounded-md border-slate-300"></label>
                        <div class="rounded-lg bg-teal-50 p-4 text-sm text-teal-900">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($calcMinutes !== null): ?>
                                <div class="font-semibold"><?php echo e($this->t('calc_result')); ?></div>
                                <div class="mt-1 text-xl font-bold"><?php echo e(intdiv($calcMinutes, 1440)); ?> <?php echo e($this->t('calc_days')); ?>, <?php echo e(intdiv($calcMinutes % 1440, 60)); ?> <?php echo e($this->t('calc_hours')); ?>, <?php echo e($calcMinutes % 60); ?> <?php echo e($this->t('calc_minutes')); ?></div>
                            <?php else: ?>
                                <?php echo e($this->t('calc_missing_data')); ?>

                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
                <div class="mt-6 flex justify-end"><button wire:click="$set('showCalculatorModal', false)" class="rounded-md bg-slate-700 px-4 py-2 text-sm font-bold text-white"><?php echo e($this->t('close')); ?></button></div>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($showOrderModal): ?>
        <div wire:click.self="closeOrderModal" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4">
            <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl bg-white p-5 shadow-xl sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-xl font-bold"><?php echo e($this->t('manage_order')); ?></h2>
                    <button wire:click="closeOrderModal" type="button" aria-label="<?php echo e($this->t('close')); ?>" class="rounded-md px-2 py-1 text-2xl font-bold leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-700">&times;</button>
                </div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->isProgrammer()): ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($orderRequestedStatus): ?>
                        <p class="mt-5 rounded-md border border-amber-400 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-950" role="status">
                            <?php echo e($this->t($orderRequestedStatus === 'completed' ? 'completion_requested' : 'interruption_requested')); ?>

                        </p>
                    <?php else: ?>
                        <div class="mt-5 grid gap-3">
                            <button wire:click="requestOrderClosure('completed')" class="rounded-md border border-teal-900 bg-teal-700 px-4 py-3 text-sm font-bold text-white shadow-md transition-colors hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2"><?php echo e($this->t('request_completion')); ?></button>
                            <button wire:click="requestOrderClosure('interrupted')" class="rounded-md border border-rose-900 bg-rose-700 px-4 py-3 text-sm font-bold text-white shadow-md transition-colors hover:bg-rose-800 focus:outline-none focus:ring-2 focus:ring-rose-700 focus:ring-offset-2"><?php echo e($this->t('request_interruption')); ?></button>
                        </div>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php else: ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->isAdmin() && ! $orderRequestedStatus): ?>
                        <div class="mt-5 grid gap-3">
                            <button wire:click="requestOrderClosure('completed')" class="rounded-md border border-teal-900 bg-teal-700 px-4 py-3 text-sm font-bold text-white shadow-md transition-colors hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2"><?php echo e($this->t('request_completion')); ?></button>
                            <button wire:click="requestOrderClosure('interrupted')" class="rounded-md border border-rose-900 bg-rose-700 px-4 py-3 text-sm font-bold text-white shadow-md transition-colors hover:bg-rose-800 focus:outline-none focus:ring-2 focus:ring-rose-700 focus:ring-offset-2"><?php echo e($this->t('request_interruption')); ?></button>
                        </div>
                    <?php elseif($orderRequestedStatus): ?>
                        <p class="mt-5 rounded-md border border-amber-400 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-950" role="status">
                            <?php echo e($this->t($orderRequestedStatus === 'completed' ? 'completion_requested' : 'interruption_requested')); ?>

                        </p>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <div class="mt-5 grid gap-4">
                        <label class="text-sm font-semibold"><?php echo e($this->t('status')); ?>

                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->isAdmin()): ?>
                            <select wire:model.live="orderStatus" class="mt-1 w-full rounded-md border-slate-300">
                                <option value="in_progress"><?php echo e($this->t('in_progress')); ?></option>
                                <option value="paused"><?php echo e($this->t('paused')); ?></option>
                                <option value="completed"><?php echo e($this->t('completed')); ?></option>
                                <option value="interrupted"><?php echo e($this->t('interrupted')); ?></option>
                            </select>
                            <?php else: ?>
                                <div class="mt-1 rounded-md border border-slate-300 bg-slate-50 px-3 py-2">
                                    <?php echo e($this->t(match ($orderRequestedStatus) {
                                        'completed' => 'execute_completion_request',
                                        'interrupted' => 'execute_interruption_request',
                                        default => 'complete_order_normally',
                                    })); ?>

                                </div>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </label>
                        <label class="text-sm font-semibold"><?php echo e($this->t('current_quantity')); ?><input wire:model="currentQuantity" type="number" min="0" class="mt-1 w-full rounded-md border-slate-300"></label>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(in_array($orderStatus, ['completed', 'interrupted'], true)): ?>
                            <label class="text-sm font-semibold"><?php echo e($this->t('good_quantity')); ?><input wire:model="goodQuantity" type="number" min="0" class="mt-1 w-full rounded-md border-slate-300"></label>
                            <label class="text-sm font-semibold"><?php echo e($this->t('bad_quantity')); ?><input wire:model="badQuantity" type="number" min="0" class="mt-1 w-full rounded-md border-slate-300"></label>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <button wire:click="$set('showOrderModal', false)" class="rounded-md px-4 py-2 text-sm font-bold text-slate-600"><?php echo e($this->t('cancel')); ?></button>
                        <button wire:click="saveOrder" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white"><?php echo e($this->t('save')); ?></button>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($showProtocolModal && ($protocolOrder = \App\Models\Order::query()->find($protocolOrderId))): ?>
        <?php ($protocol = $protocolOrder->production_protocol ?? []); ?>
        <?php ($entries = collect($protocol['entries'] ?? [])->sortByDesc(fn (array $entry) => $entry['timestamp'] ?? '')); ?>
        <div class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4">
            <div class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-start justify-between gap-3 border-b-4 border-teal-600 px-5 py-4">
                    <div>
                        <h2 class="text-xl font-bold"><?php echo e($this->t('production_protocol')); ?> · <?php echo e($protocolOrder->order_number); ?></h2>
                        <p class="text-sm text-slate-500"><?php echo e($protocolOrder->machine?->name); ?> · <?php echo e($protocolOrder->product?->name); ?></p>
                    </div>
                    <button wire:click="$set('showProtocolModal', false)" class="rounded-md px-3 py-1 text-2xl leading-none text-slate-500 hover:bg-slate-100" aria-label="<?php echo e($this->t('close')); ?>">&times;</button>
                </div>

                <div class="space-y-5 overflow-y-auto p-5">
                    <section>
                        <h3 class="font-bold"><?php echo e($this->t('protocol_entries')); ?></h3>
                        <ol class="mt-3 space-y-3">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $entries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $entry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <?php ($appearance = $this->protocolEntryAppearance(data_get($entry, 'entry_type', 'note'), data_get($entry, 'meta.quality_status'))); ?>
                                <li <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'protocol-entry-'.e($protocolOrder->id).'-'.e($loop->index).''; ?>wire:key="protocol-entry-<?php echo e($protocolOrder->id); ?>-<?php echo e($loop->index); ?>" class="rounded-r-lg <?php echo e($appearance['container']); ?> p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-2">
                                            <span class="flex h-7 w-7 items-center justify-center rounded-full text-sm font-bold <?php echo e($appearance['badge']); ?>" aria-hidden="true"><?php echo e($appearance['icon']); ?></span>
                                            <span class="rounded-full px-2.5 py-1 text-xs font-bold <?php echo e($appearance['badge']); ?>"><?php echo e($this->t('protocol_type_'.data_get($entry, 'entry_type', 'note'))); ?></span>
                                        </span>
                                        <time class="text-sm text-slate-600"><?php echo e(\Illuminate\Support\Carbon::parse(data_get($entry, 'timestamp'))->timezone(config('app.display_timezone'))->format('Y-m-d H:i:s')); ?></time>
                                    </div>
                                    <p class="mt-2 whitespace-pre-wrap text-sm"><?php echo e(data_get($entry, 'note', '')); ?></p>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($changes = data_get($entry, 'meta.changes')): ?>
                                        <ul class="mt-2 space-y-1 rounded-md bg-white/70 p-2 text-sm">
                                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $changes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $change): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                                <?php ($unit = ['cycle_time' => ' s', 'color_percentage' => ' %'][$change['field']] ?? ''); ?>
                                                <li><span class="font-semibold"><?php echo e($this->t('measured_'.$change['field'])); ?>:</span> <?php echo e($change['from'] === null ? '–' : $change['from'].$unit); ?> → <strong><?php echo e($change['to'].$unit); ?></strong></li>
                                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                        </ul>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($specialRequestId = data_get($entry, 'meta.special_permission_request_id')): ?>
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $this->specialRequestPhotos((int) $specialRequestId); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $photo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                            <a href="<?php echo e($photo->url()); ?>" target="_blank" rel="noopener" class="mt-2 mr-3 inline-block text-sm font-semibold text-teal-700 underline">📷 <?php echo e($this->t('open_photo')); ?> <?php echo e($loop->iteration); ?></a>
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
                                        <span><?php echo e($this->t('signed_by')); ?>: <?php echo e(data_get($entry, 'signed_by', $this->t('unknown_signer'))); ?></span>
                                        <span><?php echo e($this->t('current_quantity')); ?>: <?php echo e(data_get($entry, 'current_quantity', $protocolOrder->current_quantity)); ?></span>
                                    </div>
                                </li>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                <li class="rounded-lg bg-slate-50 p-4 text-sm text-slate-500"><?php echo e($this->t('no_protocol_entries')); ?></li>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </ol>
                    </section>

                    <section class="rounded-lg border border-slate-200 p-4">
                        <h3 class="font-bold"><?php echo e($this->t('add_protocol_entry')); ?></h3>
                        <div class="mt-3 grid gap-3">
                            <label class="text-sm font-semibold"><?php echo e($this->t('protocol_entry_type')); ?>

                                <select wire:model.live="protocolEntryType" class="mt-1 w-full rounded-md border-slate-300">
                                    <?php ($openProblems = array_filter($this->openProblems($protocolOrder), fn ($problem, $target) => $this->canResolveProblem($target), ARRAY_FILTER_USE_BOTH)); ?>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['note', 'parameter_change', 'machine_issue', 'mould_issue', 'other', 'resolved']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                        <?php if($type === 'resolved' && empty($openProblems)) continue; ?>
                                        <option value="<?php echo e($type); ?>"><?php echo e($this->t('protocol_type_'.$type)); ?></option>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                </select>
                            </label>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($protocolEntryType === 'resolved' && ! empty($openProblems)): ?>
                                <label class="text-sm font-semibold"><?php echo e($this->t('protocol_resolve_which')); ?>

                                    <select wire:model="protocolResolveTarget" class="mt-1 w-full rounded-md border-slate-300">
                                        <option value=""><?php echo e($this->t('select_issue')); ?></option>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $openProblems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $target => $problem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                        <option value="<?php echo e($target); ?>"><?php echo e($problem['label']); ?> · <?php echo e($this->statusLabel($problem['status'])); ?> — <?php echo e($problem['description']); ?></option>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                    </select>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['protocolResolveTarget'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-xs text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </label>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(in_array($protocolEntryType, ['machine_issue', 'mould_issue', 'other'], true)): ?>
                                <label class="flex items-center gap-2 text-sm font-semibold">
                                    <input type="checkbox" wire:model="protocolStopsProduction" class="rounded border-slate-300">
                                    <?php echo e($this->t('protocol_stops_production')); ?>

                                </label>
                                <p class="-mt-2 text-xs text-slate-500"><?php echo e($this->t('protocol_stops_production_hint')); ?></p>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($protocolEntryType === 'mould_issue' && Auth::user()->role->allows(\App\Enums\Role::CHANGE_CAVITIES)): ?>
                                <label class="flex items-center gap-2 text-sm font-semibold">
                                    <input type="checkbox" wire:model.live="protocolChangesCavities" class="rounded border-slate-300">
                                    <?php echo e($this->t('protocol_change_cavities')); ?>

                                </label>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($protocolChangesCavities): ?>
                                    <label class="text-sm font-semibold"><?php echo e($this->t('protocol_active_cavities')); ?> (<?php echo e($this->t('cavity_count')); ?>: <?php echo e($protocolOrder->mould?->cavity_count ?? '-'); ?>)
                                        <input type="number" wire:model="protocolActiveCavities" min="1" max="<?php echo e($protocolOrder->mould?->cavity_count); ?>" class="mt-1 w-full rounded-md border-slate-300">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['protocolActiveCavities'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-xs text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </label>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <label class="text-sm font-semibold"><?php echo e($this->t('current_quantity')); ?> (<?php echo e($this->t('protocol_current_quantity_hint', ['last' => $protocolOrder->current_quantity, 'max' => $protocolOrder->quantity])); ?>)
                                <input type="number" wire:model="protocolCurrentQuantity" min="<?php echo e($protocolOrder->current_quantity); ?>" max="<?php echo e($protocolOrder->quantity); ?>" class="mt-1 w-full rounded-md border-slate-300">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['protocolCurrentQuantity'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-xs text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </label>
                            <label class="text-sm font-semibold"><?php echo e($this->t($protocolEntryType === 'resolved' ? 'resolution_description' : 'protocol_entry_note')); ?>

                                <textarea wire:model="protocolEntryNote" rows="3" maxlength="2000" class="mt-1 w-full rounded-md border-slate-300"></textarea>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['protocolEntryNote'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-xs text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </label>
                        </div>
                        <div class="mt-4 flex justify-end gap-3">
                            <button wire:click="$set('showProtocolModal', false)" class="rounded-md px-4 py-2 text-sm font-bold text-slate-600"><?php echo e($this->t('cancel')); ?></button>
                            <button wire:click="addProductionProtocolEntry" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white"><?php echo e($this->t('save')); ?></button>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($showMeasuredModal): ?>
        <?php ($measuredOrder = \App\Models\Order::query()->find($measuredOrderId)); ?>
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4">
            <form wire:submit="saveMeasuredData" class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl bg-white p-5 shadow-xl sm:p-6">
                <h2 class="text-xl font-bold"><?php echo e($this->t('measured_data')); ?></h2>
                <div class="mt-5 grid gap-4">
                    <label class="text-sm font-semibold"><?php echo e($this->t('actual_cycle')); ?> (s)<input wire:model="measuredCycleSeconds" type="number" step="0.01" min="0" class="mt-1 w-full rounded-md border-slate-300"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['measuredCycleSeconds'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-xs text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></label>
                    <label class="text-sm font-semibold"><?php echo e($this->t('net_weight')); ?> (g)<input wire:model="measuredNetWeight" type="number" step="0.001" min="0" class="mt-1 w-full rounded-md border-slate-300"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['measuredNetWeight'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-xs text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></label>
                    <label class="text-sm font-semibold"><?php echo e($this->t('gross_weight')); ?> (g)<input wire:model="measuredGrossWeight" type="number" step="0.001" min="0" class="mt-1 w-full rounded-md border-slate-300"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['measuredGrossWeight'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-xs text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></label>
                    <label class="text-sm font-semibold"><?php echo e($this->t('color_percentage')); ?> (%)<input wire:model="measuredColorPercentage" type="number" step="0.01" min="0" class="mt-1 w-full rounded-md border-slate-300"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['measuredColorPercentage'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-xs text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></label>
                </div>
                <label class="mt-4 block text-sm font-semibold"><?php echo e($this->t('current_quantity')); ?> (<?php echo e($this->t('protocol_current_quantity_hint', ['last' => $measuredOrder?->current_quantity, 'max' => $measuredOrder?->quantity])); ?>)<input wire:model="measuredCurrentQuantity" type="number" min="<?php echo e($measuredOrder?->current_quantity); ?>" max="<?php echo e($measuredOrder?->quantity); ?>" class="mt-1 w-full rounded-md border-slate-300"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['measuredCurrentQuantity'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-xs text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></label>
                <div class="mt-5 flex justify-end gap-3">
                    <button type="button" wire:click="$set('showMeasuredModal', false)" class="rounded-md px-4 py-2 text-sm font-bold text-slate-600"><?php echo e($this->t('cancel')); ?></button>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white"><?php echo e($this->t('save')); ?></button>
                </div>
            </form>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($showQualityModal): ?>
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4">
            <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl bg-white p-5 shadow-xl sm:p-6">
                <h2 class="text-xl font-bold"><?php echo e($this->t($this->isColorCheckOnly() ? 'record_color_check' : 'record_quality_check')); ?></h2>
                <div class="mt-5 grid gap-4">
                    <label class="text-sm font-semibold"><?php echo e($this->t('result')); ?>

                        <select wire:model.live="qualityStatus" class="mt-1 w-full rounded-md border-slate-300">
                            <option value="good"><?php echo e($this->t('good')); ?></option>
                            <option value="warning"><?php echo e($this->t('warning')); ?></option>
                            <option value="quality_issue"><?php echo e($this->t('quality_issue')); ?></option>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->canRequestSpecialPermission()): ?>
                                <option value="special_permission"><?php echo e($this->t('request_special_permission')); ?></option>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </select>
                    </label>
                    <label class="text-sm font-semibold"><?php echo e($this->t('current_quantity')); ?>

                        <input wire:model="currentQuantity" wire:input="$set('quantityWarning', '')" type="number" min="0" class="mt-1 w-full rounded-md border-slate-300">
                    </label>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($quantityWarning !== ''): ?>
                        <div class="rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900" role="alert">
                            <p class="font-semibold"><?php echo e($quantityWarning); ?></p>
                            <p class="mt-1"><?php echo e($this->t('quantity_confirm_question')); ?></p>
                            <div class="mt-3 flex gap-2">
                                <button wire:click="saveQualityCheck(true)" class="rounded-md bg-amber-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-amber-700"><?php echo e($this->t('quantity_confirm_yes')); ?></button>
                                <button wire:click="$set('quantityWarning', '')" class="rounded-md border border-amber-400 px-3 py-1.5 text-xs font-bold text-amber-900"><?php echo e($this->t('quantity_confirm_edit')); ?></button>
                            </div>
                        </div>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($qualityStatus !== 'good' && $qualityStatus !== 'special_permission'): ?>
                        <div <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'quality-problem-fields-'.e($qualityStatus).''; ?>wire:key="quality-problem-fields-<?php echo e($qualityStatus); ?>" class="grid gap-4">-<?php echo e($qualityStatus); ?>" class="grid gap-4">
                            <label class="text-sm font-semibold"><?php echo e($this->t('problem_type')); ?>

                                <select wire:model="qualityProblemType" class="mt-1 w-full rounded-md border-slate-300">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $this->qualityProblemTypes(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $problemType): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                        <option value="<?php echo e($problemType); ?>"><?php echo e($this->t($problemType)); ?></option>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                </select>
                            </label>
                            <label class="text-sm font-semibold"><?php echo e($this->t('problem_reason')); ?>

                                <textarea wire:model="qualityProblemNote" rows="3" placeholder="<?php echo e($this->t('problem_reason_placeholder')); ?>" class="mt-1 w-full rounded-md border-slate-300"></textarea>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['qualityProblemNote'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-xs text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </label>
                        </div>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($qualityStatus === 'special_permission' && $this->canRequestSpecialPermission()): ?>
                        <div <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'special-permission-fields'; ?>wire:key="special-permission-fields" class="rounded-md border border-orange-300 bg-orange-50 p-3">
                            <label class="block text-sm font-semibold"><?php echo e($this->t('special_reason')); ?>

                                <textarea wire:model="specialReason" rows="3" class="mt-1 w-full rounded-md border-slate-300"></textarea>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['specialReason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-xs text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </label>
                            <label class="mt-3 block text-sm font-semibold"><?php echo e($this->t('special_photos')); ?>

                                <input wire:model="specialPhotos" type="file" multiple accept="image/*" class="mt-1 block w-full text-sm">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['specialPhotos.*'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-xs text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['specialPhotos'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-xs text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </label>
                            <div wire:loading wire:target="specialPhotos" class="mt-1 text-xs text-slate-500"><?php echo e($this->t('uploading')); ?></div>
                        </div>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button wire:click="$set('showQualityModal', false)" class="rounded-md px-4 py-2 text-sm font-bold text-slate-600"><?php echo e($this->t('cancel')); ?></button>
                    <button wire:click="saveQualityCheck" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white"><?php echo e($this->t('record')); ?></button>
                </div>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div><?php /**PATH C:\Users\kalap\Herd\Papirus\storage\framework\views/livewire/views/1a614361.blade.php ENDPATH**/ ?>