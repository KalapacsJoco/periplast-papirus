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

new class extends Component
{
    use WithFileUploads;

    public string $activeTab = 'machines';

    public string $productionSection = 'machines';

    public string $colorBarrelFilter = 'all';

    public string $helpSection = 'about';

    public bool $showTodoForm = false;

    #[Locked]
    public ?int $todoItemId = null;

    public string $todoDescription = '';

    public string $todoStatus = 'not_started';

    public string $maintenanceSection = 'facility';

    public bool $showMaintenanceForm = false;

    #[Locked]
    public ?int $maintenancePlanId = null;

    public string $maintenanceTitle = '';

    public string $maintenanceDescription = '';

    public string $maintenanceFrequency = 'once';

    public string $maintenanceFirstDueDate = '';

    public string $maintenanceAssignment = 'single';

    public string $maintenanceAssigneeCandidate = '';

    public array $maintenanceAssigneeIds = [];

    public array $maintenanceCompletionNotes = [];

    public string $specialReason = '';

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $specialPhotos = [];

    public bool $showSupplyModal = false;

    public string $supplySection = 'parts';

    public bool $showExternalWorkForm = false;

    public string $externalWorkDescription = '';

    public string $externalWorkAssetType = '';

    public $externalWorkMachineId = null;

    public string $externalWorkAssetName = '';

    public string $externalWorkCompanyChoice = 'Teleglob';

    public string $externalWorkCompany = '';

    #[Locked]
    public ?int $externalWorkRequestId = null;

    public string $externalWorkResolution = '';

    public $externalWorkDuration = null;

    public string $externalWorkVisitDate = '';

    public string $externalWorkReportFrom = '';

    public string $externalWorkReportTo = '';

    public string $externalWorkReportCompany = '';

    #[Locked]
    public ?int $supplyRequestId = null;

    public string $supplyDescription = '';

    public string $supplyItemNumber = '';

    public $supplyQuantity = null;

    public string $supplyPurpose = '';

    public $supplyMachineId = null;

    public $supplyMouldId = null;

    public string $supplySource = '';

    public bool $showSupplySourceModal = false;

    #[Locked]
    public ?int $supplySourceRequestId = null;

    public string $supplyReturnReason = '';

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $supplyPhotos = [];

    /** @var array<int, string> */
    public array $decisionNotes = [];

    public string $orderGroup = 'active';

    public ?int $detailMachineId = null;

    public ?int $expandedMachineId = null;

    #[Locked]
    public ?int $mouldRepairLogId = null;

    public string $mouldLogTab = 'repairs';

    #[Locked]
    public ?int $machineLogId = null;

    public string $machineLogTab = 'repairs';

    public string $equipmentIssueDescription = '';

    public string $equipmentIssueType = 'warning';

    public bool $equipmentIssueSaved = false;

    /** @var array<int, string> */
    public array $mouldNotes = [];

    public ?int $orderId = null;

    public ?int $qualityOrderId = null;

    public ?int $protocolOrderId = null;

    public bool $showOrderModal = false;

    public bool $showQualityModal = false;

    public bool $showProtocolModal = false;

    public bool $showCalculatorModal = false;

    public string $machineFilter = 'all';

    public ?int $calcProductId = null;

    public ?int $calcMouldId = null;

    public $calcCavities = null;

    public $calcCycleSeconds = null;

    public $calcQuantity = null;

    public string $orderStatus = 'in_progress';

    public ?string $orderRequestedStatus = null;

    public int $currentQuantity = 0;

    public int $goodQuantity = 0;

    public int $badQuantity = 0;

    public ?int $measuredOrderId = null;

    public bool $showMeasuredModal = false;

    public $measuredCycleSeconds = null;

    public $measuredNetWeight = null;

    public $measuredGrossWeight = null;

    public $measuredColorPercentage = null;

    public ?int $measuredCurrentQuantity = null;

    public string $qualityStatus = 'good';

    public string $quantityWarning = '';

    public string $qualityProblemType = 'surface_defect';

    public string $qualityProblemNote = '';

    public string $protocolEntryType = 'note';

    public string $protocolEntryNote = '';

    public bool $protocolStopsProduction = false;

    public bool $protocolChangesCavities = false;

    public ?int $protocolActiveCavities = null;

    public ?int $protocolCurrentQuantity = null;

    public string $protocolResolveTarget = '';

    public string $flashMessage = '';

    public string $mailWarning = '';

    public string $locale = 'hu';

    public array $repairDescriptions = [];

    public array $repairPriorities = [];

    public array $repairRoles = [];

    public array $repairWorkDescriptions = [];

    public array $repairHours = [];

    public array $repairMinutes = [];

    public array $repairTestNotes = [];

    /** @var array<int, bool> */
    public array $repairAllCavitiesWork = [];

    public array $repairReopenRoles = [];

    public array $machineRepairDescriptions = [];
    public array $machineRepairPriorities = [];
    public array $machineRepairRoles = [];
    public array $machineRepairWorkDescriptions = [];
    public array $machineRepairHours = [];
    public array $machineRepairMinutes = [];
    public array $machineRepairTestNotes = [];
    public array $machineRepairReopenRoles = [];

    #[Locked]
    public string $tabId = '';

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function mount(): void
    {
        $this->locale = session('papirus.locale', config('app.locale'));
        $this->tabId = TabAuthentication::tabIdFromRequest(request()) ?? '';
    }

    public function login(): void
    {
        $credentials = $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => $this->t('email_required'),
            'email.email' => $this->t('email_invalid'),
            'password.required' => $this->t('password_required'),
        ]);

        $throttleKey = Str::lower($credentials['email']).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $this->addError('email', $this->t('login_throttled', ['seconds' => RateLimiter::availableIn($throttleKey)]));

            return;
        }

        $guard = Auth::guard('web');

        if (! $guard->validate($credentials)) {
            RateLimiter::hit($throttleKey);
            $this->addError('email', $this->t('login_failed'));

            return;
        }

        $user = $guard->getLastAttempted();
        abort_unless($user instanceof User, 500);

        abort_unless(Str::isUuid($this->tabId), 400);

        app(TabAuthentication::class)->login($this->tabId, $user, $this->remember);
        Auth::guard('papirus-tab')->setUser($user);
        RateLimiter::clear($throttleKey);
        $this->reset('email', 'password', 'remember');
    }

    public function logout(): void
    {
        abort_unless(Str::isUuid($this->tabId), 400);

        app(TabAuthentication::class)->logout($this->tabId);
        Auth::guard('papirus-tab')->forgetUser();
        $this->redirect('/', navigate: false);
    }

    private function ensureAuthenticated(): void
    {
        abort_unless(Auth::check(), 403);
    }

    private function ensurePermission(string ...$permissions): void
    {
        $this->ensureAuthenticated();
        abort_unless(collect($permissions)->contains(fn (string $permission): bool => Auth::user()->hasPermission($permission)), 403);
    }

    public function canDo(string $permission): bool
    {
        return Auth::user()?->hasPermission($permission) ?? false;
    }

    public function isAdmin(): bool
    {
        return in_array(Auth::user()?->role, [Role::Admin, Role::Manager], true);
    }

    public function isProgrammer(): bool
    {
        return Auth::user()?->role === Role::Programmer;
    }

    public function canManageOrders(): bool
    {
        return $this->isAdmin()
            || $this->canDo(Role::PAUSE_ORDER)
            || $this->canDo(Role::INTERRUPT_ORDER)
            || $this->canExecuteOrderClosure();
    }

    public function canExecuteOrderClosure(): bool
    {
        return in_array(Auth::user()?->role, [Role::Coordinator, Role::Operator], true);
    }

    public function canCheckQuality(): bool
    {
        return $this->isAdmin() || $this->canDo(Role::CHECK_QUALITY) || $this->canDo(Role::CHECK_COLOR);
    }

    public function canViewTab(string $tab): bool
    {
        return match ($tab) {
            'machines', 'orders', 'notifications', 'maintenance', 'calculators', 'help' => true,
            'tasks' => $this->isAdmin() || $this->canDo(Role::ASSIGN_ORDER) || $this->canDo(Role::CHECK_COLOR),
            'moulds', 'products' => $this->isAdmin(),
            'admin_tasks' => Auth::user()?->role === Role::Admin,
            'supply_requests' => in_array(Auth::user()?->role, [Role::Admin, Role::Manager, Role::Coordinator, Role::Operator, Role::Maintenance, Role::Purchaser], true),
            default => false,
        };
    }

    public function selectLanguage(string $locale): void
    {
        if (! in_array($locale, ['hu', 'de'], true)) {
            return;
        }

        $this->locale = $locale;
        session(['papirus.locale' => $locale]);
    }

    public function t(string $key, array $replace = []): string
    {
        return trans('dashboard.'.$key, $replace, $this->locale);
    }

    #[Computed]
    public function machines()
    {
        return Machine::query()
            ->with(['orders' => fn ($query) => $this->boardOrders($query, ['mould:id,name,number,cavity_count,active_cavityes,status,problem_description', 'product:id,name,code', 'specialPermissionRequests'])])
            ->orderBy('name')
            ->get();
    }

    /** Unfinished orders plus those that ended within the last day, in schedule order. */
    private function boardOrders($query, array $with)
    {
        return $query
            ->where(function ($query): void {
                $query
                    ->whereIn('status', ['waiting', 'in_progress', 'paused'])
                    ->orWhere('ended_at', '>=', now()->subDay())
                    ->orWhereIn('orders.id', Order::query()
                        ->select('latest_orders.id')
                        ->from('orders as latest_orders')
                        ->whereColumn('latest_orders.machine_id', 'orders.machine_id')
                        ->whereIn('latest_orders.status', ['completed', 'interrupted'])
                        ->orderByRaw('COALESCE(latest_orders.ended_at, latest_orders.last_paused_at, latest_orders.updated_at) DESC')
                        ->orderByDesc('latest_orders.id')
                        ->limit(1));
            })
            ->with($with)
            ->orderBy('date')
            ->orderBy('id');
    }

    public function machineHasWarning(Machine $machine): bool
    {
        if ($machine->status === 'warning') {
            return true;
        }

        $order = $machine->productionMetrics()->currentOrder();

        return $order !== null
            && ($order->mould?->status === 'warning' || $this->qualityStatus($order) === 'warning');
    }

    /** Returns stopped, setup, idle, warning or running. */
    public function machineState(Machine $machine): string
    {
        $order = $machine->productionMetrics()->currentOrder();

        if (
            ! in_array($machine->status, ['active', 'warning', 'setup'], true)
            || ($order !== null && (
                ! in_array($order->mould?->status, ['active', 'warning'], true)
                || $this->qualityStatus($order) === 'quality_issue'
                || $order->hasPendingSpecialPermission()
                || $order->specialPermissionPauseCauses() !== []
            ))
        ) {
            return 'stopped';
        }

        if ($machine->status === 'setup') {
            return 'setup';
        }

        if ($order === null) {
            return 'idle';
        }

        return $this->machineHasWarning($machine) ? 'warning' : 'running';
    }

    public function machineMatchesFilter(Machine $machine, string $filter): bool
    {
        return match ($filter) {
            'active' => $machine->status === 'active' && in_array($this->machineState($machine), ['running', 'warning'], true),
            'stopped', 'setup', 'idle' => $this->machineState($machine) === $filter,
            'warning' => $this->machineHasWarning($machine),
            default => true,
        };
    }

    #[Computed]
    public function moulds()
    {
        return Mould::query()->with('products:id,name,code')->orderBy('name')->get();
    }

    #[Computed]
    public function products()
    {
        return Product::query()
            ->with(['material:id,name,code', 'color:id,name,code', 'additives:id,name,code', 'moulds:id,name,number'])
            ->orderBy('name')
            ->get();
    }

    private function repairHistoryRelations(): array
    {
        return [
            'repairRequests' => fn ($query) => $query->with(['requester', 'attempts.repairer', 'attempts.tester'])->orderBy('priority')->orderByDesc('id'),
            'notes' => fn ($query) => $query->with('author')->latest('id'),
        ];
    }

    #[Computed]
    public function mouldRepairLog(): ?Mould
    {
        return $this->mouldRepairLogId === null
            ? null
            : Mould::query()->with($this->repairHistoryRelations())->find($this->mouldRepairLogId);
    }

    #[Computed]
    public function machineLog(): ?Machine
    {
        return $this->machineLogId === null ? null : Machine::query()->with([
            'issues' => fn ($query) => $query->with(['order', 'reporter', 'requester', 'attempts.repairer', 'attempts.tester'])->latest('id'),
        ])->find($this->machineLogId);
    }

    public function openMouldRepairLog(int $mouldId): void
    {
        $this->ensureAuthenticated();
        $this->mouldRepairLogId = Mould::query()->findOrFail($mouldId)->id;
        $this->mouldLogTab = 'repairs';
        $this->resetEquipmentIssueForm();
        unset($this->mouldRepairLog);
    }

    public function closeMouldRepairLog(): void
    {
        $this->mouldRepairLogId = null;
        unset($this->mouldRepairLog);
    }

    public function selectMouldLogTab(string $tab): void
    {
        $this->mouldLogTab = in_array($tab, ['repairs', 'warnings', 'maintenance', 'notes'], true) ? $tab : 'repairs';
    }

    public function openMachineLog(int $machineId): void
    {
        $this->ensureAuthenticated();
        $machine = Machine::query()->findOrFail($machineId);
        $this->machineLogId = $machine->id;
        $this->machineLogTab = $machine->issues()->where('status', 'pending')->exists() ? 'warnings' : 'repairs';
        $this->resetEquipmentIssueForm();
        unset($this->machineLog);
    }

    public function closeMachineLog(): void
    {
        $this->machineLogId = null;
        unset($this->machineLog);
    }

    public function selectMachineLogTab(string $tab): void
    {
        $this->machineLogTab = in_array($tab, ['repairs', 'warnings', 'maintenance', 'notes'], true) ? $tab : 'repairs';
    }

    private function resetEquipmentIssueForm(): void
    {
        $this->equipmentIssueDescription = '';
        $this->equipmentIssueType = 'warning';
        $this->equipmentIssueSaved = false;
        $this->resetValidation(['equipmentIssueDescription', 'equipmentIssueType']);
    }

    public function reportEquipmentIssue(string $equipment): void
    {
        $this->ensureAuthenticated();
        abort_unless(in_array($equipment, ['machine', 'mould'], true), 422);
        $validated = $this->validate([
            'equipmentIssueDescription' => ['required', 'string', 'max:2000'],
            'equipmentIssueType' => ['required', Rule::in(['warning', 'fault'])],
        ]);
        $stop = $validated['equipmentIssueType'] === 'fault';
        $this->ensurePermission($stop ? Role::STOP_MACHINE : Role::REPORT_EQUIPMENT_WARNING);

        if ($equipment === 'machine') {
            abort_unless($this->machineLogId !== null, 422);
            app(MachineRepairWorkflow::class)->reportForMachine($this->machineLogId, Auth::user(), $validated['equipmentIssueDescription'], $stop);
            unset($this->machineLog);
        } else {
            abort_unless($this->mouldRepairLogId !== null, 422);
            app(MouldRepairWorkflow::class)->report(
                $this->mouldRepairLogId,
                Auth::user(),
                $validated['equipmentIssueDescription'],
                $stop,
                historyEntry: $this->t($stop ? 'equipment_issue_fault' : 'equipment_issue_warning').': '.$validated['equipmentIssueDescription'],
            );
            unset($this->mouldRepairLog, $this->moulds);
        }

        unset($this->machines, $this->detailMachine, $this->expandedMachine);
        $this->resetEquipmentIssueForm();
        $this->equipmentIssueSaved = true;
        $this->flashMessage = $this->t('equipment_issue_saved');
    }

    public function dismissMachineIssue(int $issueId): void
    {
        $this->ensureAuthenticated();
        app(MachineRepairWorkflow::class)->dismiss($issueId, Auth::user());
        unset($this->machineLog, $this->machines);
        $this->flashMessage = $this->t('repair_saved');
    }

    public function assignMachineRepair(int $issueId): void
    {
        $this->ensureAuthenticated();
        $validated = $this->validate([
            "machineRepairDescriptions.$issueId" => ['required', 'string', 'max:2000'],
            "machineRepairPriorities.$issueId" => ['required', 'integer', 'between:1,5'],
            "machineRepairRoles.$issueId" => ['required', Rule::in([Role::Reparation->value, Role::Maintenance->value])],
        ]);
        app(MachineRepairWorkflow::class)->assign($issueId, Auth::user(), $validated['machineRepairDescriptions'][$issueId], (int) $validated['machineRepairPriorities'][$issueId], Role::from($validated['machineRepairRoles'][$issueId]));
        unset($this->machineRepairDescriptions[$issueId], $this->machineRepairPriorities[$issueId], $this->machineRepairRoles[$issueId], $this->machineLog, $this->machines);
        $this->flashMessage = $this->t('repair_saved');
    }

    public function setMachineRepairWorkStatus(int $issueId, string $status): void
    {
        $this->ensureAuthenticated();
        app(MachineRepairWorkflow::class)->setWorkStatus($issueId, Auth::user(), $status);
        unset($this->machineLog);
        $this->flashMessage = $this->t('repair_saved');
    }

    public function finishMachineRepair(int $issueId): void
    {
        $this->ensureAuthenticated();
        $validated = $this->validate([
            "machineRepairWorkDescriptions.$issueId" => ['required', 'string', 'max:2000'],
            "machineRepairHours.$issueId" => ['required', 'integer', 'between:0,10000'],
            "machineRepairMinutes.$issueId" => ['required', 'integer', 'between:0,59'],
        ]);
        $minutes = (int) $validated['machineRepairHours'][$issueId] * 60 + (int) $validated['machineRepairMinutes'][$issueId];
        if ($minutes < 1) {
            $this->addError("machineRepairMinutes.$issueId", $this->t('repair_duration_required'));

            return;
        }
        app(MachineRepairWorkflow::class)->finish($issueId, Auth::user(), $validated['machineRepairWorkDescriptions'][$issueId], $minutes);
        unset($this->machineRepairWorkDescriptions[$issueId], $this->machineRepairHours[$issueId], $this->machineRepairMinutes[$issueId], $this->machineLog);
        $this->flashMessage = $this->t('repair_saved');
    }

    public function testMachineRepair(int $issueId, bool $passed): void
    {
        $this->ensureAuthenticated();
        $validated = $this->validate([
            "machineRepairTestNotes.$issueId" => [$passed ? 'nullable' : 'required', 'string', 'max:2000'],
        ]);
        app(MachineRepairWorkflow::class)->test($issueId, Auth::user(), $passed, $validated['machineRepairTestNotes'][$issueId] ?? null);
        unset($this->machineRepairTestNotes[$issueId], $this->machineLog, $this->machines);
        $this->flashMessage = $this->t('repair_saved');
    }

    public function reopenMachineRepair(int $issueId): void
    {
        $this->ensureAuthenticated();
        $validated = $this->validate([
            "machineRepairReopenRoles.$issueId" => ['required', Rule::in([Role::Reparation->value, Role::Maintenance->value])],
        ]);
        app(MachineRepairWorkflow::class)->reopen($issueId, Auth::user(), Role::from($validated['machineRepairReopenRoles'][$issueId]));
        unset($this->machineRepairReopenRoles[$issueId], $this->machineLog);
        $this->flashMessage = $this->t('repair_saved');
    }

    public function dismissMouldWarning(int $mouldId): void
    {
        $this->ensureAuthenticated();
        app(MouldRepairWorkflow::class)->dismissWarning($mouldId, Auth::user());
        unset($this->mouldRepairLog, $this->machines);
        $this->flashMessage = $this->t('repair_saved');
    }

    public function addMouldNote(int $mouldId): void
    {
        $this->ensureAuthenticated();
        $validated = $this->validate([
            "mouldNotes.$mouldId" => ['required', 'string', 'max:2000'],
        ]);
        Mould::query()->findOrFail($mouldId)->notes()->create([
            'user_id' => Auth::id(),
            'body' => $validated['mouldNotes'][$mouldId],
        ]);
        unset($this->mouldNotes[$mouldId], $this->mouldRepairLog);
    }

    public function createMouldRepair(int $mouldId): void
    {
        $this->ensureAuthenticated();
        $validated = $this->validate([
            "repairDescriptions.$mouldId" => ['required', 'string', 'max:2000'],
            "repairPriorities.$mouldId" => ['required', 'integer', 'between:1,5'],
            "repairRoles.$mouldId" => ['required', Rule::in([Role::Reparation->value, Role::Maintenance->value])],
        ]);
        app(MouldRepairWorkflow::class)->create(
            $mouldId,
            Auth::user(),
            $validated['repairDescriptions'][$mouldId],
            (int) $validated['repairPriorities'][$mouldId],
            Role::from($validated['repairRoles'][$mouldId]),
        );
        unset($this->repairDescriptions[$mouldId], $this->repairPriorities[$mouldId], $this->repairRoles[$mouldId], $this->mouldRepairLog, $this->machines);
        $this->flashMessage = $this->t('repair_saved');
    }

    public function setMouldRepairWorkStatus(int $requestId, string $status): void
    {
        $this->ensureAuthenticated();
        app(MouldRepairWorkflow::class)->setWorkStatus($requestId, Auth::user(), $status);
        unset($this->mouldRepairLog);
        $this->flashMessage = $this->t('repair_saved');
    }

    public function finishMouldRepair(int $requestId): void
    {
        $this->ensureAuthenticated();
        $validated = $this->validate([
            "repairWorkDescriptions.$requestId" => ['required', 'string', 'max:2000'],
            "repairHours.$requestId" => ['required', 'integer', 'between:0,10000'],
            "repairMinutes.$requestId" => ['required', 'integer', 'between:0,59'],
        ]);
        $minutes = (int) $validated['repairHours'][$requestId] * 60 + (int) $validated['repairMinutes'][$requestId];
        if ($minutes < 1) {
            $this->addError("repairMinutes.$requestId", $this->t('repair_duration_required'));

            return;
        }
        app(MouldRepairWorkflow::class)->finish($requestId, Auth::user(), $validated['repairWorkDescriptions'][$requestId], $minutes);
        unset($this->repairWorkDescriptions[$requestId], $this->repairHours[$requestId], $this->repairMinutes[$requestId], $this->mouldRepairLog);
        $this->flashMessage = $this->t('repair_saved');
    }

    public function testMouldRepair(int $requestId, bool $passed): void
    {
        $this->ensureAuthenticated();
        $validated = $this->validate([
            "repairTestNotes.$requestId" => [$passed ? 'nullable' : 'required', 'string', 'max:2000'],
        ]);
        app(MouldRepairWorkflow::class)->test($requestId, Auth::user(), $passed, $validated['repairTestNotes'][$requestId] ?? null, (bool) ($this->repairAllCavitiesWork[$requestId] ?? false));
        unset($this->repairTestNotes[$requestId], $this->repairAllCavitiesWork[$requestId], $this->mouldRepairLog, $this->machines);
        $this->flashMessage = $this->t('repair_saved');
    }

    public function reopenMouldRepair(int $requestId): void
    {
        $this->ensureAuthenticated();
        $validated = $this->validate([
            "repairReopenRoles.$requestId" => ['required', Rule::in([Role::Reparation->value, Role::Maintenance->value])],
        ]);
        app(MouldRepairWorkflow::class)->reopen($requestId, Auth::user(), Role::from($validated['repairReopenRoles'][$requestId]));
        unset($this->repairReopenRoles[$requestId], $this->mouldRepairLog);
        $this->flashMessage = $this->t('repair_saved');
    }

    public function canManageMouldRepairs(): bool
    {
        return $this->isAdmin() || Auth::user()?->role === Role::Coordinator;
    }

    public function canWorkOnMouldRepair(string $role): bool
    {
        return $this->isAdmin() || Auth::user()?->role?->value === $role;
    }

    public function canTestMouldRepair(): bool
    {
        return $this->isAdmin() || in_array(Auth::user()?->role, [Role::Coordinator, Role::Operator, Role::Maintenance, Role::QualityManager], true);
    }

    #[Computed]
    public function waitingOrders()
    {
        return Order::query()
            ->where('status', 'waiting')
            ->with(['machine:id,name', 'mould:id,name,number', 'product:id,name,code'])
            ->orderBy('order_number')
            ->get();
    }

    #[Computed]
    public function ordersForViewing()
    {
        return Order::query()
            ->with(['machine:id,name', 'product:id,name,code', 'assignedOperator:id,name'])
            ->orderByDesc('date')
            ->orderBy('order_number')
            ->get();
    }

    #[Computed]
    public function ordersForViewingByStatus(): array
    {
        $orders = $this->ordersForViewing;

        return [
            'waiting' => $orders->whereIn('status', ['waiting', 'pending']),
            'active' => $orders->whereIn('status', ['in_progress', 'in-progress', 'paused']),
            'interrupted' => $orders->whereIn('status', ['interrupted', 'cancelled', 'canceled']),
            'completed' => $orders->where('status', 'completed'),
        ];
    }

    #[Computed]
    public function ordersForAssignment()
    {
        return Order::query()
            ->whereIn('status', ['in_progress', 'paused'])
            ->whereNotNull('activated_at')
            ->whereNull('task_started_at')
            ->with(['machine:id,name', 'product:id,name,code', 'assignedOperator:id,name'])
            ->orderBy('order_number')
            ->get();
    }

    #[Computed]
    public function ordersForMyTasks()
    {
        return Order::query()
            ->where('assigned_operator_id', Auth::id())
            ->whereIn('status', ['in_progress', 'paused'])
            ->whereNull('task_started_at')
            ->with(['machine:id,name,status', 'product:id,name,code'])
            ->orderBy('order_number')
            ->get();
    }

    #[Computed]
    public function operators()
    {
        return User::query()
            ->whereIn('role', [Role::Operator->value, Role::Coordinator->value])
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    #[Computed]
    public function notifications()
    {
        return Auth::user()->notifications()->latest()->limit(50)->get();
    }

    #[Computed]
    public function unreadNotificationCount(): int
    {
        return Auth::user()->unreadNotifications()->count();
    }

    public function openCalculator(): void
    {
        $this->reset(['calcProductId', 'calcMouldId', 'calcCavities', 'calcCycleSeconds', 'calcQuantity']);
        $this->showCalculatorModal = true;
    }

    public function updatedCalcProductId(): void
    {
        $product = $this->calcProductId ? Product::query()->with('moulds:id,name,number,cavity_count')->find($this->calcProductId) : null;
        $mould = $product?->moulds->first();

        $this->calcMouldId = $mould?->id;
        $this->calcCavities = $mould?->cavity_count;
        $this->calcCycleSeconds = $product?->planned_cycle_time ? round($product->planned_cycle_time / 1000, 2) : null;
    }

    public function updatedCalcMouldId(): void
    {
        $this->calcCavities = $this->calcMouldId ? Mould::query()->find($this->calcMouldId)?->cavity_count : null;
    }

    public function calculatedProductionMinutes(): ?int
    {
        $cavities = (int) $this->calcCavities;
        $cycle = (float) $this->calcCycleSeconds;
        $quantity = (int) $this->calcQuantity;

        if ($cavities <= 0 || $cycle <= 0 || $quantity <= 0) {
            return null;
        }

        return (int) ceil(ceil($quantity / $cavities) * $cycle / 60);
    }

    public function selectTab(string $tab): void
    {
        $this->activeTab = $this->canViewTab($tab) ? $tab : 'machines';
    }

    public function selectHelpSection(string $section): void
    {
        $this->ensureAuthenticated();
        abort_unless(in_array($section, ['about', 'todo'], true), 422);
        $this->helpSection = $section;
    }

    public function updatedHelpSection(string $section): void
    {
        $this->ensureAuthenticated();
        abort_unless(in_array($section, ['about', 'todo'], true), 422);
    }

    #[Computed]
    public function todoItems()
    {
        $this->ensureAuthenticated();

        return TodoItem::query()->with('creator')->latest('id')->get();
    }

    public function openTodoForm(?int $id = null): void
    {
        $this->ensureAuthenticated();
        $item = $id === null ? null : TodoItem::query()->findOrFail($id);
        $this->todoItemId = $item?->id;
        $this->todoDescription = $item?->description ?? '';
        $this->todoStatus = $item?->status ?? 'not_started';
        $this->resetValidation();
        $this->showTodoForm = true;
    }

    public function saveTodoItem(): void
    {
        $this->ensureAuthenticated();
        $this->todoDescription = trim($this->todoDescription);
        $validated = $this->validate([
            'todoDescription' => ['required', 'string', 'max:2000'],
            'todoStatus' => ['required', Rule::in(['not_started', 'in_progress', 'completed'])],
        ]);

        if ($this->todoItemId === null) {
            TodoItem::create([
                'description' => $validated['todoDescription'],
                'status' => $validated['todoStatus'],
                'created_by' => Auth::id(),
            ]);
        } else {
            TodoItem::query()->findOrFail($this->todoItemId)->update([
                'description' => $validated['todoDescription'],
                'status' => $validated['todoStatus'],
            ]);
        }

        $this->showTodoForm = false;
        $this->todoItemId = null;
        unset($this->todoItems);
        $this->flashMessage = $this->t('todo_saved');
    }

    public function selectSupplySection(string $section): void
    {
        abort_unless(in_array($section, ['parts', 'external'], true), 422);
        $this->supplySection = $section;
    }

    public function updatedSupplySection(string $section): void
    {
        abort_unless(in_array($section, ['parts', 'external'], true), 422);
    }

    public function selectMaintenanceSection(string $section): void
    {
        abort_unless(in_array($section, ['facility', 'machine', 'mould'], true), 422);
        $this->maintenanceSection = $section;
    }

    public function updatedMaintenanceSection(string $section): void
    {
        abort_unless(in_array($section, ['facility', 'machine', 'mould'], true), 422);
    }

    public function canManageFacilityMaintenance(): bool
    {
        return $this->isAdmin() || Auth::user()?->role === Role::Coordinator;
    }

    private function ensureFacilityMaintenanceManager(): void
    {
        $this->ensureAuthenticated();
        abort_unless($this->canManageFacilityMaintenance(), 403);
    }

    #[Computed]
    public function maintenanceAssignees()
    {
        return User::query()->whereIn('role', [Role::Coordinator->value, Role::Operator->value, Role::Maintenance->value])
            ->orderBy('name')->orderBy('id')->get(['id', 'name', 'role']);
    }

    #[Computed]
    public function facilityMaintenancePlans()
    {
        $this->ensureAuthenticated();

        return FacilityMaintenancePlan::query()->where('active', true)->latest('id')->get();
    }

    #[Computed]
    public function facilityMaintenanceOccurrences()
    {
        $this->ensureAuthenticated();
        app(FacilityMaintenanceWorkflow::class)->generateDue();

        return FacilityMaintenanceOccurrence::query()->orderByDesc('due_date')->orderByDesc('id')->get();
    }

    public function openMaintenanceForm(?int $planId = null): void
    {
        $this->ensureFacilityMaintenanceManager();
        $plan = $planId === null ? null : FacilityMaintenancePlan::query()->where('active', true)->findOrFail($planId);
        $this->maintenancePlanId = $plan?->id;
        $this->maintenanceTitle = $plan?->title ?? '';
        $this->maintenanceDescription = $plan?->description ?? '';
        $this->maintenanceFrequency = $plan?->frequency ?? 'once';
        $this->maintenanceFirstDueDate = $plan?->next_due_date?->format('Y-m-d') ?? now(config('app.display_timezone'))->toDateString();
        $this->maintenanceAssigneeIds = $plan?->assignee_ids ?? [];
        $this->maintenanceAssignment = count($this->maintenanceAssigneeIds) > 1 ? 'rotation' : 'single';
        $this->maintenanceAssigneeCandidate = '';
        $this->resetValidation();
        $this->showMaintenanceForm = true;
    }

    public function addMaintenanceAssignee(): void
    {
        $this->ensureFacilityMaintenanceManager();
        $validated = $this->validate([
            'maintenanceAssigneeCandidate' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('role', [Role::Coordinator->value, Role::Operator->value, Role::Maintenance->value])],
        ]);
        $id = (int) $validated['maintenanceAssigneeCandidate'];
        if (! in_array($id, $this->maintenanceAssigneeIds, true)) {
            $this->maintenanceAssigneeIds[] = $id;
        }
        $this->maintenanceAssigneeCandidate = '';
    }

    public function removeMaintenanceAssignee(int $index): void
    {
        $this->ensureFacilityMaintenanceManager();
        abort_unless(array_key_exists($index, $this->maintenanceAssigneeIds), 422);
        array_splice($this->maintenanceAssigneeIds, $index, 1);
    }

    public function moveMaintenanceAssignee(int $index, int $direction): void
    {
        $this->ensureFacilityMaintenanceManager();
        $other = $index + $direction;
        abort_unless(in_array($direction, [-1, 1], true) && isset($this->maintenanceAssigneeIds[$index], $this->maintenanceAssigneeIds[$other]), 422);
        [$this->maintenanceAssigneeIds[$index], $this->maintenanceAssigneeIds[$other]] = [$this->maintenanceAssigneeIds[$other], $this->maintenanceAssigneeIds[$index]];
    }

    public function saveMaintenancePlan(): void
    {
        $this->ensureFacilityMaintenanceManager();
        $validated = $this->validate([
            'maintenanceTitle' => ['required', 'string', 'max:255'],
            'maintenanceDescription' => ['nullable', 'string', 'max:2000'],
            'maintenanceFrequency' => ['required', Rule::in(['once', 'weekly', 'monthly', 'semiannual', 'annual'])],
            'maintenanceFirstDueDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now(config('app.display_timezone'))->toDateString()],
            'maintenanceAssignment' => ['required', Rule::in(['single', 'rotation'])],
            'maintenanceAssigneeIds' => ['required', 'array', $this->maintenanceAssignment === 'single' ? 'size:1' : 'min:2'],
            'maintenanceAssigneeIds.*' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->whereIn('role', [Role::Coordinator->value, Role::Operator->value, Role::Maintenance->value])],
        ]);
        app(FacilityMaintenanceWorkflow::class)->create(Auth::user(), [
            'title' => $validated['maintenanceTitle'],
            'description' => $validated['maintenanceDescription'] ?? '',
            'frequency' => $validated['maintenanceFrequency'],
            'first_due_date' => $validated['maintenanceFirstDueDate'],
            'assignee_ids' => array_map('intval', $validated['maintenanceAssigneeIds']),
        ], $this->maintenancePlanId);
        $this->showMaintenanceForm = false;
        unset($this->facilityMaintenancePlans, $this->facilityMaintenanceOccurrences, $this->unreadNotificationCount);
        $this->flashMessage = $this->t('facility_maintenance_saved');
    }

    public function deactivateMaintenancePlan(int $planId): void
    {
        $this->ensureFacilityMaintenanceManager();
        app(FacilityMaintenanceWorkflow::class)->deactivate(Auth::user(), $planId);
        unset($this->facilityMaintenancePlans, $this->facilityMaintenanceOccurrences, $this->unreadNotificationCount);
        $this->flashMessage = $this->t('facility_maintenance_deleted');
    }

    public function startFacilityMaintenance(int $occurrenceId): void
    {
        $this->ensureAuthenticated();
        app(FacilityMaintenanceWorkflow::class)->start(Auth::user(), $occurrenceId);
        unset($this->facilityMaintenanceOccurrences);
    }

    public function finishFacilityMaintenance(int $occurrenceId): void
    {
        $this->ensureAuthenticated();
        $validated = $this->validate(["maintenanceCompletionNotes.$occurrenceId" => ['nullable', 'string', 'max:2000']]);
        app(FacilityMaintenanceWorkflow::class)->finish(Auth::user(), $occurrenceId, $validated['maintenanceCompletionNotes'][$occurrenceId] ?? null);
        unset($this->maintenanceCompletionNotes[$occurrenceId], $this->facilityMaintenanceOccurrences);
    }

    public function selectProductionSection(string $section): void
    {
        abort_unless(in_array($section, ['machines', 'peripherals', 'materials', 'colors'], true), 422);

        $this->productionSection = $section;
    }

    public function updatedColorBarrelFilter(string $filter): void
    {
        abort_unless(in_array($filter, ['all', 'barrel', 'shelf'], true), 422);
    }

    #[Computed]
    public function productionColors()
    {
        $this->ensureAuthenticated();
        app(ColorUsageSynchronizer::class)->sync();

        return Color::query()->where('in_use', true)
            ->when($this->colorBarrelFilter === 'barrel', fn ($query) => $query->where('in_barrel', true))
            ->when($this->colorBarrelFilter === 'shelf', fn ($query) => $query->where('in_barrel', false))
            ->orderBy('name')->orderBy('id')->get();
    }

    public function updatedProductionSection(string $section): void
    {
        abort_unless(in_array($section, ['machines', 'peripherals', 'materials', 'colors'], true), 422);
    }

    #[Computed]
    public function externalWorkRequests()
    {
        $this->ensureAuthenticated();
        abort_unless($this->canViewTab('supply_requests'), 403);

        return app(ExternalWorkRequestWorkflow::class)->visibleTo(Auth::user())
            ->with(['requester', 'machine', 'events.user'])
            ->latest('id')->get();
    }

    public function canCreateExternalWorkRequest(): bool
    {
        return Auth::check() && app(ExternalWorkRequestWorkflow::class)->canCreate(Auth::user());
    }

    public function canForwardExternalWorkRequest(ExternalWorkRequest $request): bool
    {
        return Auth::check() && app(ExternalWorkRequestWorkflow::class)->canForward(Auth::user(), $request);
    }

    public function canStartExternalWorkRequest(ExternalWorkRequest $request): bool
    {
        return Auth::check() && app(ExternalWorkRequestWorkflow::class)->canStart(Auth::user(), $request);
    }

    public function canResolveExternalWorkRequest(ExternalWorkRequest $request): bool
    {
        return Auth::check() && app(ExternalWorkRequestWorkflow::class)->canResolve(Auth::user(), $request);
    }

    #[Computed]
    public function externalWorkReportRequests()
    {
        $this->ensureAuthenticated();
        abort_unless($this->canViewTab('supply_requests'), 403);

        return app(ExternalWorkRequestWorkflow::class)->visibleTo(Auth::user())
            ->where('status', 'completed')
            ->whereNotNull('visit_date')
            ->when(filled($this->externalWorkReportFrom), fn ($query) => $query->whereDate('visit_date', '>=', $this->externalWorkReportFrom))
            ->when(filled($this->externalWorkReportTo), fn ($query) => $query->whereDate('visit_date', '<=', $this->externalWorkReportTo))
            ->when(filled($this->externalWorkReportCompany), fn ($query) => $query->where('company', $this->externalWorkReportCompany))
            ->with('machine')
            ->orderByDesc('visit_date')
            ->orderByDesc('id')
            ->get();
    }

    #[Computed]
    public function externalWorkReportCompanies()
    {
        $this->ensureAuthenticated();
        abort_unless($this->canViewTab('supply_requests'), 403);

        return app(ExternalWorkRequestWorkflow::class)->visibleTo(Auth::user())
            ->where('status', 'completed')
            ->whereNotNull('visit_date')
            ->distinct()
            ->orderBy('company')
            ->pluck('company');
    }

    public function openExternalWorkForm(): void
    {
        $this->ensureAuthenticated();
        abort_unless($this->canCreateExternalWorkRequest(), 403);
        $this->reset([
            'externalWorkDescription', 'externalWorkAssetType', 'externalWorkMachineId',
            'externalWorkAssetName', 'externalWorkResolution', 'externalWorkDuration',
        ]);
        $this->externalWorkCompanyChoice = 'Teleglob';
        $this->externalWorkCompany = '';
        $this->externalWorkVisitDate = '';
        $this->externalWorkRequestId = null;
        $this->resetValidation();
        $this->showExternalWorkForm = true;
    }

    public function updatedExternalWorkAssetType(): void
    {
        $this->externalWorkMachineId = null;
        $this->externalWorkAssetName = '';
    }

    public function saveExternalWorkRequest(): void
    {
        $this->ensureAuthenticated();
        $validated = $this->validate([
            'externalWorkDescription' => ['required', 'string', 'max:2000'],
            'externalWorkAssetType' => ['required', Rule::in(['machine', 'peripheral', 'equipment'])],
            'externalWorkMachineId' => $this->externalWorkAssetType === 'machine'
                ? ['required', 'integer', Rule::exists('machines', 'id')]
                : ['nullable'],
            'externalWorkAssetName' => $this->externalWorkAssetType === 'machine'
                ? ['nullable']
                : ['required', 'string', 'max:255'],
            'externalWorkCompanyChoice' => ['required', Rule::in(['Teleglob', 'Eurato', 'other'])],
            'externalWorkCompany' => $this->externalWorkCompanyChoice === 'other'
                ? ['required', 'string', 'max:255']
                : ['nullable', 'string', 'max:255'],
        ]);
        $machine = $validated['externalWorkAssetType'] === 'machine'
            ? Machine::query()->findOrFail((int) $validated['externalWorkMachineId'])
            : null;

        app(ExternalWorkRequestWorkflow::class)->create(Auth::user(), [
            'description' => $validated['externalWorkDescription'],
            'asset_type' => $validated['externalWorkAssetType'],
            'asset_name' => $machine?->name ?? trim($validated['externalWorkAssetName'] ?? ''),
            'machine_id' => $machine?->id,
            'company' => $validated['externalWorkCompanyChoice'] === 'other'
                ? trim($validated['externalWorkCompany'])
                : $validated['externalWorkCompanyChoice'],
        ]);
        $this->showExternalWorkForm = false;
        unset($this->externalWorkRequests);
        $this->flashMessage = $this->t('external_work_saved');
    }

    public function forwardExternalWorkRequest(int $id): void
    {
        $this->ensureAuthenticated();
        $mailSent = app(ExternalWorkRequestWorkflow::class)->forward($id, Auth::user());
        unset($this->externalWorkRequests);
        $this->flashMessage = $this->t('external_work_saved');
        $this->mailWarning = $mailSent === false ? $this->t('manager_email_failed') : '';
    }

    public function startExternalWorkRequest(int $id): void
    {
        $this->ensureAuthenticated();
        app(ExternalWorkRequestWorkflow::class)->start($id, Auth::user());
        unset($this->externalWorkRequests);
        $this->flashMessage = $this->t('external_work_saved');
    }

    public function resolveExternalWorkRequest(int $id): void
    {
        $this->ensureAuthenticated();
        abort_unless($this->externalWorkRequestId === $id, 403);
        $validated = $this->validate([
            'externalWorkResolution' => ['required', 'string', 'max:2000'],
            'externalWorkDuration' => ['required', 'integer', 'between:1,1000000'],
            'externalWorkVisitDate' => ['required', 'date_format:Y-m-d'],
        ]);
        app(ExternalWorkRequestWorkflow::class)->resolve(
            $id,
            Auth::user(),
            $validated['externalWorkResolution'],
            (int) $validated['externalWorkDuration'],
            $validated['externalWorkVisitDate'],
        );
        $this->externalWorkRequestId = null;
        $this->externalWorkResolution = '';
        $this->externalWorkDuration = null;
        $this->externalWorkVisitDate = '';
        $this->showExternalWorkForm = false;
        unset($this->externalWorkRequests);
        $this->flashMessage = $this->t('external_work_saved');
    }

    public function openExternalWorkResolution(int $id): void
    {
        $this->ensureAuthenticated();
        $request = app(ExternalWorkRequestWorkflow::class)->visibleTo(Auth::user())->findOrFail($id);
        abort_unless(app(ExternalWorkRequestWorkflow::class)->canResolve(Auth::user(), $request), 403);
        $this->externalWorkRequestId = $request->id;
        $this->externalWorkResolution = '';
        $this->externalWorkDuration = null;
        $this->externalWorkVisitDate = now()->toDateString();
        $this->resetValidation();
        $this->showExternalWorkForm = true;
    }

    #[Computed]
    public function supplyRequests()
    {
        $this->ensureAuthenticated();
        abort_unless($this->canViewTab('supply_requests'), 403);

        return app(SupplyRequestWorkflow::class)->visibleTo(Auth::user())
            ->with(['requester', 'photos', 'events.user', 'machine', 'mould'])
            ->latest('id')->get();
    }

    #[Computed]
    public function supplyMachines()
    {
        return Machine::query()->orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function supplyMoulds()
    {
        return Mould::query()->orderBy('name')->get(['id', 'name', 'number']);
    }

    public function canCreateSupplyRequest(): bool
    {
        return Auth::check() && app(SupplyRequestWorkflow::class)->canCreate(Auth::user());
    }

    public function canReviewSupplyRequest(SupplyRequest $request): bool
    {
        return Auth::check() && app(SupplyRequestWorkflow::class)->canReview(Auth::user(), $request);
    }

    public function canAdvanceSupplyRequest(): bool
    {
        return in_array(Auth::user()?->role, [Role::Purchaser, Role::Manager, Role::Admin], true);
    }

    public function canEnterSupplySource(): bool
    {
        return in_array(Auth::user()?->role, [Role::Coordinator, Role::Manager, Role::Admin], true);
    }

    public function canEditSupplySource(SupplyRequest $request): bool
    {
        return Auth::check() && app(SupplyRequestWorkflow::class)->canEditSource(Auth::user(), $request);
    }

    public function updatedSupplyPurpose(): void
    {
        $this->supplyMachineId = null;
        $this->supplyMouldId = null;
    }

    public function openSupplyRequestForm(): void
    {
        $this->ensureAuthenticated();
        abort_unless($this->canCreateSupplyRequest(), 403);
        $this->reset(['supplyRequestId', 'supplyDescription', 'supplyItemNumber', 'supplyQuantity', 'supplyPurpose', 'supplyMachineId', 'supplyMouldId', 'supplySource', 'supplyReturnReason', 'supplyPhotos']);
        $this->resetValidation();
        $this->showSupplyModal = true;
    }

    public function editSupplyRequest(int $id): void
    {
        $this->ensureAuthenticated();
        $workflow = app(SupplyRequestWorkflow::class);
        $request = $workflow->visibleTo(Auth::user())->findOrFail($id);
        abort_unless($workflow->canReview(Auth::user(), $request), 403);
        $this->supplyRequestId = $request->id;
        $this->supplyDescription = $request->description;
        $this->supplyItemNumber = $request->item_number ?? '';
        $this->supplyQuantity = $request->quantity;
        $this->supplyPurpose = $request->purpose_type ?? '';
        $this->supplyMachineId = $request->machine_id;
        $this->supplyMouldId = $request->mould_id;
        $this->supplySource = $request->supplier_source ?? '';
        $this->supplyReturnReason = '';
        $this->supplyPhotos = [];
        $this->resetValidation();
        $this->showSupplyModal = true;
    }

    public function saveSupplyRequest(bool $return = false): void
    {
        $this->ensureAuthenticated();
        $validated = $this->validate([
            'supplyDescription' => ['required', 'string', 'max:2000'],
            'supplyItemNumber' => ['nullable', 'string', 'max:255'],
            'supplyQuantity' => ['required', 'integer', 'between:1,1000000'],
            'supplyPurpose' => ['required', Rule::in(['machine', 'mould', 'plant'])],
            'supplyMachineId' => $this->supplyPurpose === 'machine' ? ['required', 'integer', Rule::exists('machines', 'id')] : ['nullable'],
            'supplyMouldId' => $this->supplyPurpose === 'mould' ? ['required', 'integer', Rule::exists('moulds', 'id')] : ['nullable'],
            'supplySource' => ['nullable', 'string', 'max:255'],
            'supplyPhotos' => ['array', 'max:5'],
            'supplyPhotos.*' => ['image', 'max:10240'],
            'supplyReturnReason' => [$return ? 'required' : 'nullable', 'string', 'max:2000'],
        ]);
        $data = [
            'description' => $validated['supplyDescription'],
            'item_number' => filled($validated['supplyItemNumber'] ?? null) ? $validated['supplyItemNumber'] : null,
            'quantity' => (int) $validated['supplyQuantity'],
            'purpose_type' => $validated['supplyPurpose'],
            'machine_id' => $validated['supplyPurpose'] === 'machine' ? (int) $validated['supplyMachineId'] : null,
            'mould_id' => $validated['supplyPurpose'] === 'mould' ? (int) $validated['supplyMouldId'] : null,
        ];
        if ($this->canEnterSupplySource()) {
            $data['supplier_source'] = filled($validated['supplySource'] ?? null) ? trim($validated['supplySource']) : null;
        }
        $workflow = app(SupplyRequestWorkflow::class);
        if ($this->supplyRequestId === null) {
            abort_if($return, 422);
            $mailSent = $workflow->create(Auth::user(), $data, $this->supplyPhotos);
        } else {
            $mailSent = $workflow->review($this->supplyRequestId, Auth::user(), $data, $this->supplyPhotos, $return, $validated['supplyReturnReason'] ?? null);
        }
        $this->showSupplyModal = false;
        $this->supplyPhotos = [];
        unset($this->supplyRequests);
        $this->flashMessage = $this->t('supply_saved');
        $this->mailWarning = $mailSent === false ? $this->t('manager_email_failed') : '';
    }

    public function advanceSupplyRequest(int $id, string $status): void
    {
        $this->ensureAuthenticated();
        app(SupplyRequestWorkflow::class)->advance($id, Auth::user(), $status);
        unset($this->supplyRequests);
        $this->flashMessage = $this->t('supply_saved');
    }

    public function editSupplySource(int $id): void
    {
        $this->ensureAuthenticated();
        $workflow = app(SupplyRequestWorkflow::class);
        $request = $workflow->visibleTo(Auth::user())->findOrFail($id);
        abort_unless($workflow->canEditSource(Auth::user(), $request), 403);
        $this->supplySourceRequestId = $request->id;
        $this->supplySource = $request->supplier_source ?? '';
        $this->resetValidation();
        $this->showSupplySourceModal = true;
    }

    public function saveSupplySource(): void
    {
        $this->ensureAuthenticated();
        $validated = $this->validate(['supplySource' => ['nullable', 'string', 'max:255']]);
        abort_unless($this->supplySourceRequestId !== null, 422);
        $source = filled($validated['supplySource'] ?? null) ? trim($validated['supplySource']) : null;
        app(SupplyRequestWorkflow::class)->updateSource($this->supplySourceRequestId, Auth::user(), $source);
        $this->showSupplySourceModal = false;
        $this->supplySourceRequestId = null;
        unset($this->supplyRequests);
        $this->flashMessage = $this->t('supply_saved');
    }

    public function selectOrderGroup(string $group): void
    {
        abort_unless(in_array($group, ['active', 'interrupted', 'waiting', 'completed'], true), 422);

        $this->orderGroup = $group;
    }

    public function updatedOrderGroup(string $group): void
    {
        abort_unless(in_array($group, ['active', 'interrupted', 'waiting', 'completed'], true), 422);
    }

    #[Computed]
    public function detailMachine()
    {
        return $this->machineWithDetails($this->detailMachineId);
    }

    #[Computed]
    public function expandedMachine()
    {
        return $this->machineWithDetails($this->expandedMachineId);
    }

    private function machineWithDetails(?int $machineId): ?Machine
    {
        if (! $machineId) {
            return null;
        }

        return Machine::query()
            ->with([
                'moulds:id,name,number',
                'orders' => fn ($query) => $this->boardOrders($query, ['mould', 'product.material', 'product.color', 'product.additives', 'specialPermissionRequests']),
            ])
            ->find($machineId);
    }

    public function toggleMachineRow(int $machineId): void
    {
        $this->ensureAuthenticated();
        $this->expandedMachineId = $this->expandedMachineId === $machineId ? null : Machine::findOrFail($machineId)->id;
        unset($this->expandedMachine);
    }

    public function openMachineDetail(int $machineId): void
    {
        $this->ensureAuthenticated();
        $this->detailMachineId = Machine::findOrFail($machineId)->id;
    }

    public function closeMachineDetail(): void
    {
        $this->detailMachineId = null;
    }

    public function openOrderModal(int $orderId): void
    {
        $this->ensureAuthenticated();
        $order = Order::findOrFail($orderId);
        abort_unless(
            $this->isAdmin()
            || Auth::user()->role === Role::Programmer
            || $this->canExecuteOrderClosure(),
            403
        );
        abort_unless(in_array($order->status, ['in_progress', 'paused'], true), 422);
        if ($this->canExecuteOrderClosure()) {
            abort_unless($order->requested_status === null || in_array($order->requested_status, ['completed', 'interrupted'], true), 422);
            abort_unless($this->shouldShowManageOrder($order), 422);
        }
        $this->orderId = $order->id;
        $this->orderRequestedStatus = $order->requested_status;
        $this->orderStatus = match (true) {
            $this->isAdmin() => $order->requested_status ?? $order->status,
            $this->canExecuteOrderClosure() => $order->requested_status ?? 'completed',
            default => '',
        };
        $this->currentQuantity = $order->current_quantity;
        $this->goodQuantity = $order->good_quantity;
        $this->badQuantity = $order->bad_quantity;
        $this->resetValidation();
        $this->showOrderModal = true;
    }

    public function closeOrderModal(): void
    {
        $this->showOrderModal = false;
    }

    public function requestOrderClosure(string $requestedStatus): void
    {
        abort_unless($this->isProgrammer() || $this->isAdmin(), 403);
        $this->ensurePermission(Role::INTERRUPT_ORDER);
        abort_unless(in_array($requestedStatus, ['completed', 'interrupted'], true), 422);

        $order = Order::query()->find($this->orderId);
        if (! $order || ! in_array($order->status, ['in_progress', 'paused'], true)) {
            $this->showOrderModal = false;
            $this->flashMessage = $this->t('order_no_longer_active');
            unset($this->machines, $this->waitingOrders, $this->ordersForViewing, $this->ordersForViewingByStatus);

            return;
        }

        if ($order->requested_status !== null) {
            $this->orderRequestedStatus = $order->requested_status;
            $this->showOrderModal = false;
            $this->flashMessage = $this->t('order_closure_already_requested');
            unset($this->machines, $this->waitingOrders, $this->ordersForViewing, $this->ordersForViewingByStatus);

            return;
        }

        $updated = Order::query()
            ->whereKey($order->id)
            ->whereIn('status', ['in_progress', 'paused'])
            ->whereNull('requested_status')
            ->update(['requested_status' => $requestedStatus]);

        if ($updated !== 1) {
            $currentOrder = Order::query()->find($order->id);
            $this->orderRequestedStatus = $currentOrder?->requested_status;
            $this->showOrderModal = false;
            $this->flashMessage = $currentOrder?->requested_status !== null
                ? $this->t('order_closure_already_requested')
                : $this->t('order_no_longer_active');
            unset($this->machines, $this->waitingOrders, $this->ordersForViewing, $this->ordersForViewingByStatus);

            return;
        }

        $order->refresh();
        $requestEvent = $requestedStatus === 'completed' ? 'completion_requested' : 'interruption_requested';
        $order->appendProtocolEntry(
            $order->current_quantity,
            'order_status',
            $this->t($requestEvent.'_note'),
        );
        $this->notifyWorkflowRecipients($order->refresh(), $requestEvent);

        $this->orderRequestedStatus = $requestedStatus;
        $this->showOrderModal = false;
        $this->flashMessage = $this->t($requestEvent);
        unset($this->machines, $this->waitingOrders, $this->ordersForViewing, $this->ordersForViewingByStatus);
    }

    public function saveOrder(): void
    {
        $this->ensureAuthenticated();
        $order = Order::findOrFail($this->orderId);
        $isExecutor = $this->canExecuteOrderClosure();
        abort_unless($this->isAdmin() || $isExecutor, 403);
        if ($isExecutor) {
            abort_unless($order->requested_status === null || in_array($order->requested_status, ['completed', 'interrupted'], true), 422);
            abort_unless($order->requested_status !== null || $this->shouldShowManageOrder($order), 422);
        }

        $allowedStatuses = match (true) {
            $this->isAdmin() => ['in_progress', 'paused', 'completed', 'interrupted'],
            $order->requested_status !== null => [$order->requested_status],
            default => ['completed'],
        };
        $requiresCounts = in_array($this->orderStatus, ['completed', 'interrupted'], true);
        $validated = $this->validate([
            'orderStatus' => ['required', Rule::in($allowedStatuses)],
            'currentQuantity' => ['required', 'integer', 'min:0'],
            'goodQuantity' => [$requiresCounts ? 'required' : 'sometimes', 'integer', 'min:0'],
            'badQuantity' => [$requiresCounts ? 'required' : 'sometimes', 'integer', 'min:0'],
        ]);

        if ($isExecutor) {
            abort_unless(
                in_array($order->status, ['in_progress', 'paused'], true)
                && (
                    $order->requested_status === $validated['orderStatus']
                    || $order->requested_status === null && $validated['orderStatus'] === 'completed'
                ),
                422
            );
        }

        $quantity = min($validated['currentQuantity'], $order->quantity);
        $updates = [
            'status' => $validated['orderStatus'],
            'current_quantity' => $quantity,
            'requested_status' => null,
        ];

        if ($validated['orderStatus'] === 'in_progress') {
            abort_if($order->specialPermissionBlocksRestart(), 422, $this->t('production_blocked_by_issue'));
            abort_unless($order->canRunProduction(), 422, $this->t('production_blocked_by_issue'));
            $protocol = is_array($order->production_protocol) ? $order->production_protocol : [];
            $protocol['automatic_pause'] = null;
            $updates['production_protocol'] = $protocol;
        }

        if ($validated['orderStatus'] === 'paused' && $order->specialPermissionPauseCauses() === []) {
            $protocol = is_array($order->production_protocol) ? $order->production_protocol : [];
            $protocol['automatic_pause'] = null;
            $updates['production_protocol'] = $protocol;
        }

        if ($validated['orderStatus'] === 'in_progress' && ! $order->started_at) {
            $updates['started_at'] = now();
        }
        if (in_array($validated['orderStatus'], ['paused', 'interrupted'], true)) {
            $updates['last_paused_at'] = now();
        }
        if (in_array($validated['orderStatus'], ['completed', 'interrupted'], true)) {
            $updates['good_quantity'] = $validated['goodQuantity'];
            $updates['bad_quantity'] = $validated['badQuantity'];
        }
        if ($validated['orderStatus'] === 'completed') {
            $updates['ended_at'] = now();
        }

        $previousStatus = $order->status;
        $order->update($updates);
        $this->orderRequestedStatus = null;
        $order->appendProtocolEntry($quantity, 'order_status', $this->t('order_status_note', ['status' => $this->statusLabel($validated['orderStatus'])]));
        $this->showOrderModal = false;
        $this->flashMessage = $this->t('order_status_updated');
        unset($this->machines, $this->waitingOrders, $this->ordersForViewing, $this->ordersForViewingByStatus);
    }

    public function activateOrder(int $orderId): void
    {
        $this->ensurePermission(Role::ACTIVATE_ORDER);
        $order = Order::findOrFail($orderId);
        abort_unless(in_array($order->status, ['waiting', 'paused', 'interrupted'], true), 422);
        abort_if($order->specialPermissionBlocksRestart(), 422, $this->t('production_blocked_by_issue'));
        abort_unless($order->canBeActivated(), 422, $this->t('order_activation_blocked_broken_machine'));
        $isReactivation = $order->status === 'interrupted';
        $protocol = is_array($order->production_protocol) ? $order->production_protocol : [];
        $protocol['automatic_pause'] = null;
        $updates = [
            'status' => 'in_progress',
            'requested_status' => null,
            'started_at' => $isReactivation ? now() : ($order->started_at ?? now()),
            'activated_at' => $isReactivation || $order->status === 'waiting' ? now() : $order->activated_at,
            'last_paused_at' => null,
            'production_protocol' => $protocol,
        ];

        if ($isReactivation) {
            $updates = array_merge($updates, [
                'assigned_operator_id' => null,
                'task_started_at' => null,
                'measured_cycle_time' => null,
                'measured_net_weight' => null,
                'measured_gross_weight' => null,
                'measured_color_percentage' => null,
                'measured_at' => null,
            ]);
        }

        $order->update($updates);
        $order->appendProtocolEntry($order->current_quantity, 'order_status', $this->t('order_activated_note'));
        if (Auth::user()->role === Role::Programmer) {
            $this->notifyWorkflowRecipients($order->refresh(), 'activated');
        }
        $this->flashMessage = $this->t('order_activated');
        unset($this->machines, $this->waitingOrders, $this->ordersForViewing, $this->ordersForViewingByStatus);
    }

    public function canEnterMeasuredData(): bool
    {
        return $this->isAdmin() || $this->canDo(Role::ENTER_MEASURED_DATA);
    }

    public function openMeasuredModal(int $orderId): void
    {
        $this->ensurePermission(Role::ENTER_MEASURED_DATA);
        $order = Order::findOrFail($orderId);
        $this->measuredOrderId = $order->id;
        $this->measuredCycleSeconds = $order->measured_cycle_time === null ? null : $order->measured_cycle_time / 1000;
        $this->measuredNetWeight = $order->measured_net_weight;
        $this->measuredGrossWeight = $order->measured_gross_weight;
        $this->measuredColorPercentage = $order->measured_color_percentage;
        $this->measuredCurrentQuantity = null;
        $this->resetValidation();
        $this->showMeasuredModal = true;
    }

    public function saveMeasuredData(): void
    {
        $this->ensurePermission(Role::ENTER_MEASURED_DATA);
        $order = Order::findOrFail($this->measuredOrderId);
        $validated = $this->validate([
            'measuredCycleSeconds' => ['required', 'numeric', 'gt:0'],
            'measuredNetWeight' => ['required', 'numeric', 'min:0'],
            'measuredGrossWeight' => ['required', 'numeric', 'min:0'],
            'measuredColorPercentage' => ['required', 'numeric', 'min:0'],
            'measuredCurrentQuantity' => ['required', 'integer', 'min:'.(int) $order->current_quantity, 'max:'.(int) $order->quantity],
        ]);

        $changes = $order->updateMeasured([
            'cycle_time' => (int) round((float) $validated['measuredCycleSeconds'] * 1000),
            'net_weight' => (float) $validated['measuredNetWeight'],
            'gross_weight' => (float) $validated['measuredGrossWeight'],
            'color_percentage' => (float) $validated['measuredColorPercentage'],
        ]);
        $order->appendProtocolEntry($validated['measuredCurrentQuantity'], 'parameter_change', $this->t('measured_data_saved_note'), ['changes' => $changes]);

        $this->showMeasuredModal = false;
        $this->flashMessage = $this->t('measured_data_saved');
        unset($this->machines, $this->waitingOrders);
    }

    public function openQualityModal(int $orderId): void
    {
        $this->ensurePermission(Role::CHECK_QUALITY, Role::CHECK_COLOR);
        $order = Order::findOrFail($orderId);
        if ($this->hasOpenQualityIssues($order)) {
            $this->flashMessage = $this->t('resolve_quality_issue_first');

            return;
        }

        if (! $order->hasMeasuredData()) {
            $this->flashMessage = $this->t('measured_data_required');

            return;
        }
        $this->qualityOrderId = $order->id;
        $this->currentQuantity = $order->current_quantity;
        $this->qualityStatus = 'good';
        $this->qualityProblemType = $this->qualityProblemTypes()[0];
        $this->qualityProblemNote = '';
        $this->quantityWarning = '';
        $this->specialReason = '';
        $this->specialPhotos = [];
        $this->resetValidation();
        $this->showQualityModal = true;
    }

    public function isColorCheckOnly(): bool
    {
        return $this->canDo(Role::CHECK_COLOR) && ! $this->canDo(Role::CHECK_QUALITY);
    }

    /** @return list<string> */
    public function qualityProblemTypes(): array
    {
        return $this->isColorCheckOnly()
            ? ['color_issue']
            : ['surface_defect', 'dimension_issue', 'color_issue', 'material_issue', 'burn_mark', 'flash', 'short_shot', 'contamination', 'other'];
    }

    public function saveQualityCheck(bool $confirmed = false): void
    {
        $this->ensurePermission(Role::CHECK_QUALITY, Role::CHECK_COLOR);
        $order = Order::findOrFail($this->qualityOrderId);
        abort_unless(! $this->hasOpenQualityIssues($order), 422, $this->t('resolve_quality_issue_first'));
        $isColorCheck = $this->isColorCheckOnly();
        $validated = $this->validate([
            'qualityStatus' => ['required', Rule::in($this->canRequestSpecialPermission() ? ['good', 'warning', 'quality_issue', 'special_permission'] : ['good', 'warning', 'quality_issue'])],
            'currentQuantity' => ['required', 'integer', 'min:0'],
            'qualityProblemType' => ['required_unless:qualityStatus,good,special_permission', 'nullable', Rule::in($this->qualityProblemTypes())],
            'qualityProblemNote' => ['nullable', 'string', 'max:1000', Rule::requiredIf(! in_array($this->qualityStatus, ['good', 'special_permission'], true))],
        ]);

        $wantsSpecial = $validated['qualityStatus'] === 'special_permission';
        if ($wantsSpecial) {
            $this->validate([
                'specialReason' => ['required', 'string', 'max:2000'],
                'specialPhotos' => ['array', 'max:5'],
                'specialPhotos.*' => ['image', 'max:10240'],
            ]);
        }

        abort_unless($order->hasMeasuredData(), 422, $this->t('measured_data_required'));
        $quantity = min($validated['currentQuantity'], $order->quantity);

        if (! $confirmed) {
            $expectedQuantity = $this->expectedQuantity($order);

            if ($quantity < $order->current_quantity) {
                $this->quantityWarning = $this->t('quantity_below_last_warning', ['last' => $order->current_quantity]);

                return;
            }

            if ($expectedQuantity !== null && $quantity > $expectedQuantity) {
                $this->quantityWarning = $this->t('quantity_above_expected_warning', ['expected' => $expectedQuantity]);

                return;
            }
        }

        $this->quantityWarning = '';

        if ($wantsSpecial) {
            $this->createSpecialPermissionRequest($order, null, $quantity);
            $this->specialReason = '';
            $this->specialPhotos = [];
            $this->showQualityModal = false;
            $this->flashMessage = $this->t('special_requested_flash');
            unset($this->machines);

            return;
        }

        $protocol = $order->production_protocol ?? [];
        $checks = $protocol['quality_checks'] ?? [];
        $qualityIssues = $protocol['quality_issues'] ?? [];
        $qualityIssueId = null;

        if ($validated['qualityStatus'] === 'quality_issue') {
            $qualityIssueId = (string) Str::uuid();
            $qualityIssues[] = [
                'id' => $qualityIssueId,
                'status' => 'open',
                'problem_type' => $validated['qualityProblemType'],
                'problem_note' => $validated['qualityProblemNote'],
                'reported_at' => now()->toIso8601String(),
                'signed_by' => Auth::user()->name,
                'signed_by_user_id' => Auth::id(),
            ];
        }

        $checks[] = [
            'checked_at' => now()->toIso8601String(),
            'quality_status' => $validated['qualityStatus'],
            'current_quantity' => $quantity,
            'check_type' => $isColorCheck ? 'color' : 'quality',
            'signed_by' => Auth::user()->name,
            'signed_by_user_id' => Auth::id(),
            'problem_type' => $validated['qualityStatus'] === 'good' ? null : $validated['qualityProblemType'],
            'problem_note' => $validated['qualityStatus'] === 'good' ? null : $validated['qualityProblemNote'],
        ];
        $followUpStatus = $validated['qualityStatus'] === 'quality_issue' ? 'stopped' : ($validated['qualityStatus'] === 'warning' ? 'warning' : null);
        $orderUpdates = [
            'production_protocol' => array_merge($protocol, [
                'quality_status' => $validated['qualityStatus'],
                'last_quality_check_at' => now()->toIso8601String(),
                'quality_checks' => $checks,
                'quality_issues' => $qualityIssues,
            ]),
        ];

        $order->update($orderUpdates);
        $approvedNow = $validated['qualityStatus'] === 'good'
            && ! $isColorCheck
            && $order->qm_approved_at === null
            && $this->canDo(Role::APPROVE_QUALITY);
        if ($approvedNow) {
            $order->update(['qm_approved_at' => now()]);
        }
        if ($qualityIssueId !== null) {
            $order->pauseForIssue('quality:'.$qualityIssueId, $validated['qualityProblemNote']);
        }

        if ($order->machine?->status === 'setup' && $order->hasMeasuredData()) {
            $order->machine->update(['status' => 'active', 'problem_description' => null]);
            unset($this->machines, $this->detailMachine, $this->expandedMachine);
        }
        $order->appendProtocolEntry($quantity,
            'quality_check',
            $this->t('quality_check_note', ['status' => $this->statusLabel($validated['qualityStatus'])])
                .($validated['qualityStatus'] !== 'good' && filled($validated['qualityProblemNote'] ?? null) ? ': '.$validated['qualityProblemNote'] : ''),
            ['quality_status' => $validated['qualityStatus']]
        );
        if ($approvedNow) {
            $order->appendProtocolEntry($quantity, 'quality_approved', $this->t('quality_approved_note', [
                'user' => Auth::user()->name,
                'time' => $order->qm_approved_at->format('Y-m-d H:i'),
            ]));
        }
        $this->showQualityModal = false;
        $this->flashMessage = $followUpStatus === 'stopped'
            ? $this->t('quality_issue_stopped')
            : $this->t('quality_check_saved');
        unset($this->machines);
    }

    public function canRequestSpecialPermission(): bool
    {
        return $this->canDo(Role::REQUEST_SPECIAL_PERMISSION) && ! $this->isColorCheckOnly();
    }

    private function createSpecialPermissionRequest(Order $order, ?string $qualityIssueId, int $quantity): void
    {
        $request = SpecialPermissionRequest::create([
            'product_id' => $order->product_id,
            'order_id' => $order->id,
            'quality_issue_id' => $qualityIssueId,
            'requested_by' => Auth::id(),
            'reason' => $this->specialReason,
            'status' => 'pending',
        ]);

        foreach ($this->specialPhotos as $upload) {
            $request->photos()->create(Photo::attributesFromUpload($upload, Auth::id()));
        }

        $order->pauseForIssue('special:'.$request->id, $this->specialReason);
        $order->appendProtocolEntry($quantity, 'special_permission_requested',
            $this->t('special_requested_note', ['user' => Auth::user()->name, 'reason' => $this->specialReason]),
            ['special_permission_request_id' => $request->id]
        );

        $notification = new SpecialPermissionNotification($request, 'special_requested', Auth::user()->name);
        User::query()->where('role', Role::Admin->value)->each(fn (User $admin) => $admin->notify($notification));

        if (filled(config('papirus.admin_email'))) {
            try {
                Notification::route('mail', config('papirus.admin_email'))->notify($notification);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    public function decideSpecialPermission(int $requestId, bool $approve): void
    {
        abort_unless(Auth::user()?->role === Role::Admin, 403);
        $request = SpecialPermissionRequest::query()->where('status', 'pending')->findOrFail($requestId);
        $note = trim($this->decisionNotes[$requestId] ?? '');
        $request->update([
            'status' => $approve ? 'approved' : 'rejected',
            'decided_by' => Auth::id(),
            'decided_at' => now(),
            'decision_note' => $note !== '' ? $note : null,
        ]);

        $order = $request->order;
        if ($order !== null) {
            $protocol = $order->production_protocol ?? [];
            $issueId = $request->quality_issue_id;

            if ($approve && $order->status === 'paused') {
                $automaticPause = is_array($protocol['automatic_pause'] ?? null) ? $protocol['automatic_pause'] : [];
                $causes = is_array($automaticPause['causes'] ?? null) ? $automaticPause['causes'] : [];
                $automaticPause['causes'] = array_values(array_unique([...$causes, 'special:'.$request->id]));
                $protocol['automatic_pause'] = $automaticPause;
                $order->update(['production_protocol' => $protocol]);
            }

            if ($approve && $issueId !== null) {
                $issues = collect($protocol['quality_issues'] ?? [])->map(function (array $issue) use ($issueId): array {
                    if (($issue['id'] ?? null) === $issueId) {
                        $issue['status'] = 'resolved';
                        $issue['resolved_at'] = now()->toIso8601String();
                        $issue['resolved_by'] = Auth::user()->name;
                        $issue['resolution'] = 'special_permission';
                    }

                    return $issue;
                })->all();
                $stillOpen = collect($issues)->contains(fn (array $issue): bool => ($issue['status'] ?? 'open') === 'open');
                $protocol['quality_issues'] = $issues;
                $protocol['quality_status'] = $stillOpen ? 'quality_issue' : 'good';
                $order->update(['production_protocol' => $protocol]);
            }

            $quantity = (int) $order->fresh()->current_quantity;
            $order->appendProtocolEntry($quantity,
                $approve ? 'special_permission_approved' : 'special_permission_rejected',
                $this->t($approve ? 'special_approved_note' : 'special_rejected_note', ['user' => Auth::user()->name])
                    .($note !== '' ? ': '.$note : ''),
                ['special_permission_request_id' => $request->id]
            );

            if ($approve) {
                if ($issueId !== null) {
                    $order->fresh()->resolveIssuePause('quality:'.$issueId);
                }
            }
        }

        $event = $approve ? 'special_approved' : 'special_rejected';
        $notification = new SpecialPermissionNotification($request, $event, Auth::user()->name);
        $roles = $approve
            ? [Role::Coordinator->value, Role::Operator->value, Role::QualityManager->value]
            : [];
        User::query()
            ->where(fn ($query) => $query->whereIn('role', $roles)->orWhere('id', $request->requested_by))
            ->each(fn (User $recipient) => $recipient->notify($notification));

        unset($this->specialPermissionRequests, $this->pendingSpecialPermissionCount, $this->machines, $this->detailMachine, $this->expandedMachine);
        $this->flashMessage = $this->t($approve ? 'special_approved_flash' : 'special_rejected_flash');
    }

    public function startSpecialPermissionProduction(int $orderId): void
    {
        abort_unless(in_array(Auth::user()?->role, [Role::Coordinator, Role::Operator], true), 403);

        $order = Order::query()->with(['machine.orders', 'mould'])->findOrFail($orderId);
        $specialCauses = $order->specialPermissionPauseCauses();
        $causes = data_get($order->production_protocol, 'automatic_pause.causes', []);
        $approvedCauses = $order->specialPermissionRequests()
            ->where('status', 'approved')
            ->get()
            ->map(fn (SpecialPermissionRequest $request): string => 'special:'.$request->id)
            ->all();

        abort_unless(
            $order->machine?->productionMetrics()->currentOrder()?->is($order)
            && $specialCauses !== []
            && is_array($causes)
            && count($causes) === count($specialCauses)
            && array_diff($specialCauses, $approvedCauses) === []
            && ! $order->hasPendingSpecialPermission()
            && $order->canRunProduction(allowMachineSetup: true),
            422,
            $this->t('production_blocked_by_issue')
        );

        if ($order->machine->status === 'setup') {
            $order->machine->update(['status' => 'active', 'problem_description' => null]);
        }

        foreach ($specialCauses as $cause) {
            $order->fresh()->resolveIssuePause($cause);
        }

        $this->flashMessage = $this->t('special_production_started');
        unset($this->machines, $this->detailMachine, $this->expandedMachine, $this->waitingOrders, $this->ordersForViewing, $this->ordersForViewingByStatus);
    }

    #[Computed]
    public function specialPermissionRequests()
    {
        return SpecialPermissionRequest::query()
            ->with(['product', 'order.machine', 'requester', 'photos'])
            ->where('status', 'pending')
            ->oldest()
            ->get();
    }

    #[Computed]
    public function pendingSpecialPermissionCount(): int
    {
        return Auth::user()?->role === Role::Admin ? SpecialPermissionRequest::query()->where('status', 'pending')->count() : 0;
    }

    public function specialRequestPhotos(int $requestId)
    {
        return Photo::query()
            ->where('photoable_type', (new SpecialPermissionRequest)->getMorphClass())
            ->where('photoable_id', $requestId)
            ->get();
    }

    public function assignOperator(int $orderId, string $operatorId): void
    {
        $this->ensurePermission(Role::ASSIGN_ORDER);
        $order = Order::query()
            ->whereIn('status', ['in_progress', 'paused'])
            ->findOrFail($orderId);
        $previousOperatorId = $order->assigned_operator_id;

        if ($operatorId === '') {
            $order->update(['assigned_operator_id' => null]);
            if ($previousOperatorId !== null) {
                $order->appendProtocolEntry($order->current_quantity,
                    'assignment',
                    $this->t('operator_unassigned_note')
                );
            }
        } else {
            $operator = User::query()
                ->whereKey($operatorId)
                ->whereIn('role', [Role::Operator->value, Role::Coordinator->value])
                ->firstOrFail();
            $assignmentChanged = (int) $order->assigned_operator_id !== $operator->id;

            $order->update(['assigned_operator_id' => $operator->id]);
            if ($assignmentChanged) {
                $operator->notify(new OrderWorkflowNotification($order, 'assigned', Auth::user()->name));
                $order->appendProtocolEntry($order->current_quantity,
                    'assignment',
                    $this->t('operator_assignment_note', ['operator' => $operator->name])
                );
            }
        }

        $this->flashMessage = $this->t('operator_assigned');
        unset($this->ordersForAssignment, $this->ordersForMyTasks);
    }

    public function startAssignedTask(int $orderId): void
    {
        abort_unless(in_array(Auth::user()?->role, [Role::Operator, Role::Coordinator], true), 403);

        $order = Order::query()
            ->where('assigned_operator_id', Auth::id())
            ->where('status', 'in_progress')
            ->whereNull('task_started_at')
            ->findOrFail($orderId);

        $order->update(['task_started_at' => now()]);
        $order->machine()->update([
            'status' => 'setup',
            'problem_description' => null,
        ]);
        app(ColorUsageSynchronizer::class)->sync();
        $order->appendProtocolEntry($order->current_quantity, 'task_started', $this->t('task_started_note'));

        $this->flashMessage = $this->t('task_started');
        if (Auth::user()->role === Role::Operator && ! $order->hasMeasuredData() && $this->canEnterMeasuredData()) {
            $this->openMeasuredModal($order->id);
        }
        unset($this->machines, $this->ordersForMyTasks, $this->ordersForAssignment);
    }

    public function openProductionProtocol(int $orderId): void
    {
        $this->ensureAuthenticated();
        $this->protocolOrderId = Order::query()->findOrFail($orderId)->id;
        $this->protocolEntryType = 'note';
        $this->protocolEntryNote = '';
        $this->protocolStopsProduction = false;
        $this->protocolChangesCavities = false;
        $this->protocolActiveCavities = null;
        $this->protocolCurrentQuantity = null;
        $this->protocolResolveTarget = '';
        $this->resetValidation();
        $this->showProtocolModal = true;
    }

    public function addProductionProtocolEntry(): void
    {
        $this->ensureAuthenticated();
        $order = Order::query()->findOrFail($this->protocolOrderId);
        $validated = $this->validate([
            'protocolEntryType' => ['required', Rule::in(['note', 'parameter_change', 'machine_issue', 'mould_issue', 'other', 'resolved'])],
            'protocolEntryNote' => ['required', 'string', 'max:2000'],
            'protocolCurrentQuantity' => ['required', 'integer', 'min:'.(int) $order->current_quantity, 'max:'.(int) $order->quantity],
        ]);

        $type = $validated['protocolEntryType'];
        $note = $validated['protocolEntryNote'];
        $stop = $this->protocolStopsProduction;

        if ($type === 'resolved') {
            $problems = array_filter(
                $this->openProblems($order),
                fn (array $problem, string $target): bool => $this->canResolveProblem($target),
                ARRAY_FILTER_USE_BOTH,
            );
            $this->validate(['protocolResolveTarget' => ['required', Rule::in(array_keys($problems))]]);
            $target = $this->protocolResolveTarget;
            $problem = $problems[$target];
            if (str_starts_with($target, 'quality:')) {
                $this->ensurePermission(Role::START_MACHINE, Role::CHECK_QUALITY, Role::CHECK_COLOR);
            } else {
                $this->ensurePermission(Role::START_MACHINE);
            }
            $note = $this->t('protocol_resolved_note', [
                'target' => $problem['label'],
                'problem' => $problem['description'],
                'solution' => $note,
            ]);
        } elseif (in_array($type, ['machine_issue', 'mould_issue', 'other'], true)) {
            $this->ensurePermission($stop ? Role::STOP_MACHINE : Role::REPORT_EQUIPMENT_WARNING);
        }

        $changeCavities = $type === 'mould_issue' && $this->protocolChangesCavities;
        if ($changeCavities) {
            $this->ensurePermission(Role::CHANGE_CAVITIES);
            $maxCavities = (int) $order->mould?->cavity_count;
            $this->validate(['protocolActiveCavities' => ['required', 'integer', 'min:1', 'max:'.max(1, $maxCavities)]]);
            $note .= ' '.$this->t('protocol_active_cavities_note', ['count' => $this->protocolActiveCavities, 'total' => $maxCavities]);
        }

        // A megadott számlálóállás a bejegyzés új számlálási alapja, így a fészekszám-váltás után innen számol tovább.
        $restoreCavities = $type === 'resolved' && $target === 'mould' && $problem['equipment']->hasClosedCavities();
        $meta = match (true) {
            $changeCavities => ['active_cavities' => $this->protocolActiveCavities],
            $restoreCavities => ['active_cavities' => $problem['equipment']->cavity_count],
            default => [],
        };
        if (in_array($type, ['mould_issue', 'machine_issue', 'other'], true)) {
            DB::transaction(function () use ($order, $validated, $type, $note, $meta, $stop, $changeCavities): void {
                $order->appendProtocolEntry($validated['protocolCurrentQuantity'], $type, $note, $meta);
                if ($type === 'mould_issue') {
                    if ($order->mould_id) {
                        app(MouldRepairWorkflow::class)->report($order->mould_id, Auth::user(), $note, $stop, $changeCavities ? (int) $this->protocolActiveCavities : null);
                    }
                } else {
                    app(MachineRepairWorkflow::class)->report($order, Auth::user(), $note, $stop);
                }
            }, 5);
        } else {
            $order->appendProtocolEntry($validated['protocolCurrentQuantity'], $type, $note, $meta);
            match ($type) {
                'resolved' => $this->resolveProblem($problem, $target),
                default => null,
            };
        }

        unset($this->machines);
        $this->protocolEntryNote = '';
        $this->protocolResolveTarget = '';
        $this->protocolStopsProduction = false;
        $this->protocolChangesCavities = false;
        $this->protocolActiveCavities = null;
        $this->protocolCurrentQuantity = null;
        $this->flashMessage = $this->t('protocol_entry_saved');
    }

    public function markNotificationsRead(): void
    {
        $this->ensureAuthenticated();
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);
        unset($this->notifications, $this->unreadNotificationCount);
    }

    public function notificationText(array $data): string
    {
        $replace = [
            'order' => $data['order_number'] ?? '',
            'actor' => $data['actor'] ?? '',
            'product' => $data['product'] ?? '',
            'mould' => $data['mould'] ?? '',
            'machine' => $data['machine'] ?? '',
            'id' => $data['supply_request_id'] ?? $data['external_work_request_id'] ?? '',
            'title' => $data['maintenance_title'] ?? '',
            'date' => $data['due_date'] ?? '',
        ];

        return match ($data['event'] ?? '') {
            'activated' => $this->t('notification_activated', $replace),
            'paused' => $this->t('notification_paused', $replace),
            'interrupted' => $this->t('notification_interrupted', $replace),
            'completion_requested' => $this->t('notification_completion_requested', $replace),
            'interruption_requested' => $this->t('notification_interruption_requested', $replace),
            'assigned' => $this->t('notification_assigned', $replace),
            'special_requested' => $this->t('notification_special_requested', $replace),
            'special_approved' => $this->t('notification_special_approved', $replace),
            'special_rejected' => $this->t('notification_special_rejected', $replace),
            'mould_issue_reported' => $this->t('notification_mould_issue_reported', $replace),
            'repair_requested' => $this->t('notification_repair_requested', $replace),
            'repair_awaiting_test' => $this->t('notification_repair_awaiting_test', $replace),
            'repair_test_failed' => $this->t('notification_repair_test_failed', $replace),
            'machine_issue_reported' => $this->t('notification_machine_issue_reported', $replace),
            'machine_repair_requested' => $this->t('notification_machine_repair_requested', $replace),
            'machine_repair_awaiting_test' => $this->t('notification_machine_repair_awaiting_test', $replace),
            'machine_repair_test_failed' => $this->t('notification_machine_repair_test_failed', $replace),
            'facility_maintenance_assigned' => $this->t('notification_facility_maintenance_assigned', $replace),
            'supply_coordinator_review' => $this->t('notification_supply_coordinator_review', $replace),
            'supply_manager_review' => $this->t('notification_supply_manager_review', $replace),
            'supply_returned' => $this->t('notification_supply_returned', $replace),
            'supply_approved' => $this->t('notification_supply_approved', $replace),
            'supply_ordered' => $this->t('notification_supply_ordered', $replace),
            'supply_received' => $this->t('notification_supply_received', $replace),
            'external_work_coordinator_review' => $this->t('notification_external_work_coordinator_review', $replace),
            'external_work_manager_review' => $this->t('notification_external_work_manager_review', $replace),
            'external_work_in_progress' => $this->t('notification_external_work_in_progress', $replace),
            'external_work_completed' => $this->t('notification_external_work_completed', $replace),
            default => $this->t('notification_unknown'),
        };
    }

    private function notifyWorkflowRecipients(Order $order, string $event): void
    {
        User::query()
            ->whereIn('role', [Role::Coordinator->value, Role::Operator->value])
            ->each(fn (User $recipient) => $recipient->notify(
                new OrderWorkflowNotification($order, $event, Auth::user()->name)
            ));
    }

    public function statusClass(string $status): string
    {
        return match ($status) {
            'active', 'in_progress', 'good' => 'bg-emerald-100 text-emerald-800',
            'warning' => 'bg-amber-100 text-amber-800',
            'stopped', 'broken', 'needs_repair', 'quality_issue', 'interrupted' => 'bg-red-100 text-red-800',
            'under_repair', 'setup' => 'bg-blue-100 text-blue-800',
            default => 'bg-slate-200 text-slate-700',
        };
    }

    public function statusLabel(string $status): string
    {
        return match ($status) {
            'active' => $this->t('active'),
            'inactive' => $this->t('inactive'),
            'stopped' => $this->t('stopped'),
            'standby' => $this->t('standby'),
            'warning' => $this->t('warning'),
            'broken' => $this->t('broken'),
            'needs_repair' => $this->t('needs_repair'),
            'under_repair' => $this->t('under_repair'),
            'setup' => $this->t('setup'),
            'in_progress' => $this->t('in_progress'),
            'paused' => $this->t('paused'),
            'completed' => $this->t('completed'),
            'interrupted' => $this->t('interrupted'),
            'good' => $this->t('good'),
            'quality_issue' => $this->t('quality_issue'),
            default => $status,
        };
    }

    public function progress(Order $order): int
    {
        return $order->quantity > 0 ? min(100, (int) round(($order->current_quantity / $order->quantity) * 100)) : 0;
    }

    public function productionStartedAt(Order $order): ?Carbon
    {
        $checks = collect(data_get($order->production_protocol, 'quality_checks', []))
            ->filter(fn ($check) => is_array($check) && ($check['quality_status'] ?? null) === 'good' && ! empty($check['checked_at']))
            ->map(fn (array $check) => Carbon::parse($check['checked_at']));

        return $checks->isEmpty() ? null : $checks->min();
    }

    public function expectedQuantity(Order $order): ?int
    {
        $cycleMs = $order->measured_cycle_time;
        $cavities = $order->mould?->producingCavities();
        $startedAt = $this->productionStartedAt($order);

        if (! $startedAt || ! $cycleMs || ! $cavities || $order->quantity <= 0) {
            return null;
        }

        $end = $order->ended_at ?? ($order->status === 'paused' ? $order->last_paused_at : null) ?? now();
        $latestCounterEntry = collect(data_get($order->production_protocol, 'entries', []))
            ->filter(fn ($entry): bool => is_array($entry)
                && is_string($entry['timestamp'] ?? null)
                && isset($entry['current_quantity']))
            ->map(fn (array $entry): array => [
                'timestamp' => Carbon::parse($entry['timestamp']),
                'quantity' => max(0, (int) $entry['current_quantity']),
            ])
            ->filter(fn (array $entry): bool => $entry['timestamp']->greaterThanOrEqualTo($startedAt))
            ->sortBy(fn (array $entry): int => $entry['timestamp']->getTimestamp())
            ->last();
        $baselineAt = $latestCounterEntry['timestamp'] ?? $startedAt;
        $baselineQuantity = $latestCounterEntry['quantity'] ?? 0;
        $elapsedMs = max(0, $baselineAt->diffInMilliseconds($end, false));

        return (int) min($order->quantity, $baselineQuantity + floor($elapsedMs / $cycleMs) * $cavities);
    }

    public function remainingProductionMilliseconds(Order $order): ?int
    {
        $measuredCycleTime = $order->measured_cycle_time;
        $cavities = $order->mould?->producingCavities();

        if ($order->status !== 'in_progress' || ! $measuredCycleTime || ! $cavities || $order->quantity <= 0) {
            return null;
        }

        $remainingQuantity = max(0, $order->quantity - $order->current_quantity);
        $remainingCycles = (int) ceil($remainingQuantity / $cavities);

        return $remainingCycles * $measuredCycleTime;
    }

    public function shouldShowManageOrder(Order $order): bool
    {
        if ($this->isAdmin() || $this->isProgrammer()) {
            return true;
        }

        if ($order->requested_status !== null) {
            return true;
        }

        $remainingMilliseconds = $this->remainingProductionMilliseconds($order);

        return $remainingMilliseconds !== null && $remainingMilliseconds <= 30 * 60 * 1000;
    }

    public function expectedProgress(Order $order): ?int
    {
        $expected = $this->expectedQuantity($order);

        return $expected === null ? null : (int) round($expected / $order->quantity * 100);
    }

    public function qualityStatus(Order $order): string
    {
        $protocol = $order->production_protocol ?? [];
        if ($this->hasOpenQualityIssues($order)) {
            return 'quality_issue';
        }

        $qualityStatus = $protocol['quality_status'] ?? null;

        if (in_array($qualityStatus, ['good', 'warning', 'quality_issue'], true)) {
            return $qualityStatus;
        }

        $qualityChecks = $protocol['quality_checks'] ?? [];
        $lastQualityCheck = is_array($qualityChecks) ? end($qualityChecks) : null;
        $lastStatus = is_array($lastQualityCheck) ? ($lastQualityCheck['quality_status'] ?? null) : null;

        return in_array($lastStatus, ['good', 'warning', 'quality_issue'], true) ? $lastStatus : 'good';
    }

    public function lastQualityCheckAt(Order $order): ?Carbon
    {
        $timestamp = data_get($order->production_protocol, 'last_quality_check_at');

        return is_string($timestamp) && $timestamp !== '' ? Carbon::parse($timestamp) : null;
    }

    public function qualityCheckOverdue(Order $order): bool
    {
        $lastCheck = $this->lastQualityCheckAt($order);

        return $lastCheck === null || $lastCheck->lte(now()->subHours(3));
    }

    public function protocolEntryAppearance(string $type, ?string $qualityStatus = null): array
    {
        if ($type === 'quality_check') {
            return match ($qualityStatus) {
                'good' => ['container' => 'border-l-4 border-emerald-500 bg-emerald-50', 'badge' => 'bg-emerald-100 text-emerald-800', 'icon' => '✓'],
                'warning' => ['container' => 'border-l-4 border-amber-500 bg-amber-50', 'badge' => 'bg-amber-100 text-amber-800', 'icon' => '!'],
                'quality_issue' => ['container' => 'border-l-4 border-red-500 bg-red-50', 'badge' => 'bg-red-100 text-red-800', 'icon' => '!'],
                default => ['container' => 'border-l-4 border-teal-500 bg-teal-50', 'badge' => 'bg-teal-100 text-teal-800', 'icon' => '✓'],
            };
        }

        return match ($type) {
            'machine_issue', 'mould_issue', 'issue' => ['container' => 'border-l-4 border-red-500 bg-red-50', 'badge' => 'bg-red-100 text-red-800', 'icon' => '!'],
            'parameter_change' => ['container' => 'border-l-4 border-amber-500 bg-amber-50', 'badge' => 'bg-amber-100 text-amber-800', 'icon' => '⚙'],
            'quality_approved' => ['container' => 'border-l-4 border-emerald-600 bg-emerald-50', 'badge' => 'bg-emerald-100 text-emerald-800', 'icon' => '✔'],
            'special_permission_requested' => ['container' => 'border-l-4 border-orange-500 bg-orange-50', 'badge' => 'bg-orange-100 text-orange-800', 'icon' => '?'],
            'special_permission_approved' => ['container' => 'border-l-4 border-emerald-600 bg-emerald-50', 'badge' => 'bg-emerald-100 text-emerald-800', 'icon' => '✔'],
            'special_permission_rejected' => ['container' => 'border-l-4 border-red-500 bg-red-50', 'badge' => 'bg-red-100 text-red-800', 'icon' => '✕'],
            'machine_status', 'mould_status' => ['container' => 'border-l-4 border-blue-500 bg-blue-50', 'badge' => 'bg-blue-100 text-blue-800', 'icon' => '↻'],
            'assignment', 'task_started' => ['container' => 'border-l-4 border-violet-500 bg-violet-50', 'badge' => 'bg-violet-100 text-violet-800', 'icon' => '▶'],
            'order_status', 'production_update' => ['container' => 'border-l-4 border-cyan-500 bg-cyan-50', 'badge' => 'bg-cyan-100 text-cyan-800', 'icon' => '↔'],
            default => ['container' => 'border-l-4 border-slate-400 bg-slate-50', 'badge' => 'bg-slate-200 text-slate-700', 'icon' => '•'],
        };
    }

    /** Resolves a selected equipment or quality fault and resumes only automatically paused orders that are ready. */
    private function resolveProblem(array $problem, string $target): void
    {
        if (str_starts_with($target, 'special:')) {
            $requestId = (int) substr($target, strlen('special:'));
            SpecialPermissionRequest::query()->whereKey($requestId)->where('status', 'rejected')->update(['status' => 'closed']);
            $problem['order']->fresh()->resolveIssuePause($target);

            return;
        }

        if (str_starts_with($target, 'quality:')) {
            /** @var Order $order */
            $order = $problem['order'];
            $issueId = substr($target, strlen('quality:'));
            $protocol = is_array($order->production_protocol) ? $order->production_protocol : [];
            $issues = is_array($protocol['quality_issues'] ?? null) ? $protocol['quality_issues'] : [];
            $resolvedIssue = false;

            foreach ($issues as &$issue) {
                if (is_array($issue) && (string) ($issue['id'] ?? '') === $issueId && ($issue['status'] ?? 'open') === 'open') {
                    $issue['status'] = 'resolved';
                    $issue['resolved_at'] = now()->toIso8601String();
                    $issue['resolution'] = $this->protocolEntryNote;
                    $issue['resolved_by'] = Auth::user()->name;
                    $issue['resolved_by_user_id'] = Auth::id();
                    $resolvedIssue = true;

                    break;
                }
            }
            unset($issue);

            if ($issueId === 'legacy' && ! $resolvedIssue) {
                $protocol['legacy_quality_resolution'] = [
                    'resolved_at' => now()->toIso8601String(),
                    'resolution' => $this->protocolEntryNote,
                    'resolved_by' => Auth::user()->name,
                    'resolved_by_user_id' => Auth::id(),
                ];
                $resolvedIssue = true;
            }

            abort_unless($resolvedIssue, 422);
            $protocol['quality_issues'] = $issues;
            $protocol['quality_status'] = collect($issues)
                ->contains(fn ($issue): bool => is_array($issue) && ($issue['status'] ?? 'open') === 'open')
                    ? 'quality_issue'
                    : 'good';
            $order->update(['production_protocol' => $protocol]);

            $cause = 'quality:'.$issueId;
            if ($issueId === 'legacy' && $order->status === 'paused' && ! is_array($protocol['automatic_pause'] ?? null)
                && $order->pause_description === $this->t('quality_paused_reason')) {
                $protocol['automatic_pause'] = ['causes' => [$cause]];
                $order->update(['production_protocol' => $protocol]);
            }

            $order->resolveIssuePause($cause);

            return;
        }

        $equipment = $problem['equipment'];
        $equipment->update(['status' => 'active', 'problem_description' => null]);
        if ($target === 'mould' && $equipment->hasClosedCavities()) {
            $equipment->update(['active_cavityes' => $equipment->cavity_count]);
        }
        Order::resolveEquipmentIssue($target, $equipment->id);
    }

    private function hasOpenQualityIssues(Order $order): bool
    {
        $protocol = is_array($order->production_protocol) ? $order->production_protocol : [];
        $issues = is_array($protocol['quality_issues'] ?? null) ? $protocol['quality_issues'] : [];

        if (collect(is_array($issues) ? $issues : [])
            ->contains(fn ($issue): bool => is_array($issue) && ($issue['status'] ?? 'open') === 'open')) {
            return true;
        }

        return $issues === [] && ($protocol['quality_status'] ?? null) === 'quality_issue';
    }

    /** Equipment and unresolved quality faults that can be selected for resolution. */
    public function openProblems(Order $order): array
    {
        $problems = [];
        $faulty = ['warning', 'stopped', 'broken', 'inactive', 'maintenance', 'standby', 'needs_repair', 'under_repair'];

        foreach (['machine' => $order->machine, 'mould' => $order->mould] as $target => $equipment) {
            if ($target === 'machine' && $equipment?->issues()->whereNotIn('status', ['dismissed', 'completed'])->exists()) {
                continue;
            }
            if ($target === 'mould' && $equipment?->repairRequests()->where('status', '!=', 'completed')->exists()) {
                continue;
            }
            if ($equipment && in_array($equipment->status, $faulty, true)) {
                $problems[$target] = [
                    'label' => $this->t('protocol_target_'.$target),
                    'description' => $equipment->problem_description ?: $this->statusLabel($equipment->status),
                    'status' => $equipment->status,
                    'equipment' => $equipment,
                ];
            }
        }

        $protocol = is_array($order->production_protocol) ? $order->production_protocol : [];
        $qualityIssues = is_array($protocol['quality_issues'] ?? null) ? $protocol['quality_issues'] : [];
        foreach (is_array($qualityIssues) ? $qualityIssues : [] as $issue) {
            if (! is_array($issue) || ($issue['status'] ?? 'open') !== 'open' || blank($issue['id'] ?? null)) {
                continue;
            }

            $problems['quality:'.$issue['id']] = [
                'label' => $this->t('protocol_target_quality'),
                'description' => $this->t($issue['problem_type'] ?? 'other').': '.($issue['problem_note'] ?? ''),
                'status' => 'quality_issue',
                'order' => $order,
            ];
        }

        if ($qualityIssues === [] && ($protocol['quality_status'] ?? null) === 'quality_issue') {
            $lastIssue = collect($protocol['quality_checks'] ?? [])
                ->last(fn ($check): bool => is_array($check) && ($check['quality_status'] ?? null) === 'quality_issue');
            $problems['quality:legacy'] = [
                'label' => $this->t('protocol_target_quality'),
                'description' => filled(data_get($lastIssue, 'problem_note'))
                    ? data_get($lastIssue, 'problem_note')
                    : $this->t('quality_issue'),
                'status' => 'quality_issue',
                'order' => $order,
            ];
        }

        foreach (SpecialPermissionRequest::query()->where('order_id', $order->id)->where('status', 'rejected')->get() as $rejected) {
            $problems['special:'.$rejected->id] = [
                'label' => $this->t('special_permission'),
                'description' => $this->t('special_rejected_problem').($rejected->decision_note ? ': '.$rejected->decision_note : ''),
                'status' => 'quality_issue',
                'order' => $order,
            ];
        }

        return $problems;
    }

    public function canResolveProblem(string $target): bool
    {
        return str_starts_with($target, 'quality:')
            ? $this->canDo(Role::START_MACHINE) || $this->canDo(Role::CHECK_QUALITY) || $this->canDo(Role::CHECK_COLOR)
            : $this->canDo(Role::START_MACHINE);
    }
};
?>

<div class="min-h-screen bg-slate-100 text-slate-700">
    @guest
        <div class="flex min-h-screen items-center justify-center p-4">
            <form wire:submit="login" class="w-full max-w-sm rounded-xl border-t-4 border-teal-600 bg-white p-6 shadow-lg sm:p-8">
                <img src="{{ asset('logo.png') }}" alt="Periplast" class="mx-auto h-24 w-auto">
                <h1 class="mt-3 text-center text-sm text-slate-500">{{ $this->t('login_title') }}</h1>
                <div class="mt-6 space-y-4">
                    <label class="block text-sm font-semibold">{{ $this->t('email') }}
                        <input wire:model="email" type="email" autocomplete="username" autofocus class="mt-1 w-full rounded-md border-slate-300">
                    </label>
                    <label class="block text-sm font-semibold">{{ $this->t('password') }}
                        <input wire:model="password" type="password" autocomplete="current-password" class="mt-1 w-full rounded-md border-slate-300">
                    </label>
                    <label class="flex items-center gap-2 text-sm"><input wire:model="remember" type="checkbox" class="rounded border-slate-300"> {{ $this->t('remember_me') }}</label>
                    @error('email')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    @error('password')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" class="mt-6 w-full rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white hover:bg-teal-800">{{ $this->t('login') }}</button>
                <div class="mt-4 flex justify-center">
                    @include('partials.language-switcher')
                </div>
            </form>
        </div>
    @else
    <header x-data="{ menuOpen: false }" x-init="new ResizeObserver(() => document.documentElement.style.setProperty('--header-h', $el.offsetHeight + 'px')).observe($el)" class="sticky top-0 z-40 border-b-4 border-teal-600 bg-white shadow-sm">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-2 sm:px-6">
            <div class="flex items-center gap-3">
                <button type="button" x-on:click="menuOpen = !menuOpen" x-bind:aria-expanded="menuOpen" aria-label="Menu" class="relative rounded-md border border-slate-300 p-2 text-slate-700 hover:bg-slate-100 md:hidden">
                    <svg x-show="! menuOpen" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="menuOpen" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    @if ($this->unreadNotificationCount > 0)
                        <span class="absolute -right-1.5 -top-1.5 h-3 w-3 rounded-full bg-red-600 ring-2 ring-white"></span>
                    @endif
                </button>
                <img src="{{ asset('logo.png') }}" alt="Periplast" class="h-10 w-auto sm:h-12">
                <span class="hidden text-sm font-semibold text-slate-500 lg:inline">{{ $this->t('live_overview') }}</span>
            </div>
            <div class="flex items-center gap-3">
                @include('partials.language-switcher')
                <span class="hidden text-sm font-medium text-slate-600 md:inline">{{ auth()->user()->name }}</span>
                <button wire:click="logout" class="rounded-md bg-slate-700 px-3 py-1.5 text-xs font-bold text-white hover:bg-slate-800">{{ $this->t('logout') }}</button>
            </div>
        </div>
        <nav wire:poll.15s class="border-t border-slate-100" aria-label="Main">
            <div x-bind:class="menuOpen ? 'flex' : 'hidden md:flex'" class="mx-auto max-w-7xl flex-col gap-1 px-2 py-2 md:flex-row md:overflow-x-auto md:py-0 sm:px-4">
                @foreach (['machines' => 'production', 'tasks' => 'tasks', 'orders' => 'orders', 'supply_requests' => 'supply_requests', 'notifications' => 'notifications', 'maintenance' => 'maintenance', 'calculators' => 'calculators', 'moulds' => 'moulds', 'products' => 'products', 'admin_tasks' => 'admin_tasks', 'help' => 'help'] as $tab => $label)
                    @if ($this->canViewTab($tab))
                    <button wire:click="selectTab('{{ $tab }}')" x-on:click="menuOpen = false" @class(['shrink-0 whitespace-nowrap rounded-md px-4 py-3 text-left text-sm font-semibold transition md:rounded-none md:border-b-2', 'bg-teal-50 text-teal-700 md:border-teal-600 md:bg-transparent' => $activeTab === $tab, 'text-slate-600 hover:text-teal-700 md:border-transparent' => $activeTab !== $tab])>
                        {{ $this->t($label) }}
                        @if ($tab === 'admin_tasks' && $this->pendingSpecialPermissionCount > 0)
                            <span class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-bold text-white">{{ $this->pendingSpecialPermissionCount }}</span>
                        @endif
                        @if ($tab === 'notifications' && $this->unreadNotificationCount > 0)
                            <span class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-bold text-white">{{ $this->unreadNotificationCount }}</span>
                        @endif
                    </button>
                    @endif
                @endforeach
            </div>
        </nav>
    </header>

    <main @class([
        'mx-auto w-full max-w-none px-3 py-5 sm:px-5 sm:py-6' => $activeTab === 'machines',
        'mx-auto max-w-7xl px-4 py-5 sm:px-6 sm:py-6' => $activeTab !== 'machines',
    ])>
        @if ($flashMessage)
            <div class="mb-5 flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                {{ $flashMessage }}
                <button wire:click="$set('flashMessage', '')" class="font-bold" aria-label="{{ $this->t('cancel') }}">&times;</button>
            </div>
        @endif
        @if ($mailWarning)
            <div class="mb-5 flex items-center justify-between rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
                {{ $mailWarning }}
                <button wire:click="$set('mailWarning', '')" class="font-bold" aria-label="{{ $this->t('close') }}">&times;</button>
            </div>
        @endif

        @if ($activeTab === 'machines')
            <nav class="mb-4 flex flex-wrap gap-2" aria-label="{{ $this->t('production') }}">
                @foreach (['machines', 'peripherals', 'materials', 'colors'] as $section)
                    <button
                        type="button"
                        wire:click="selectProductionSection('{{ $section }}')"
                        @class([
                            'rounded-lg border px-4 py-2 text-sm font-semibold transition',
                            'border-teal-700 bg-teal-700 text-white' => $productionSection === $section,
                            'border-slate-200 bg-white text-slate-700 hover:border-teal-400 hover:bg-teal-50' => $productionSection !== $section,
                        ])
                        aria-pressed="{{ $productionSection === $section ? 'true' : 'false' }}"
                    >{{ $this->t($section) }}</button>
                @endforeach
            </nav>
        @endif

        @if ($activeTab === 'machines' && $productionSection === 'machines')
            <section wire:poll.15s>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <h1 class="text-2xl font-bold text-slate-900">{{ $this->t('machines') }}</h1>
                    <select wire:model.live="machineFilter" aria-label="{{ $this->t('machine_status_label') }}" class="rounded-md border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="all">{{ $this->t('all_machines') }}</option>
                        <option value="active">{{ $this->t('active_machines') }}</option>
                        <option value="warning">{{ $this->t('warning_machines') }}</option>
                        <option value="stopped">{{ $this->t('stopped_machines') }}</option>
                        <option value="setup">{{ $this->t('setup_machines') }}</option>
                        <option value="idle">{{ $this->t('idle_machines') }}</option>
                    </select>
                </div>

                <div class="hidden xl:block">
                    <table class="w-full table-auto border-separate border-spacing-y-1.5 text-left text-[11px] leading-tight [&_td]:break-words [&_td]:px-1.5 [&_th]:px-1.5 [&_th]:align-bottom [&_th]:text-[10px]">
                        <thead class="text-slate-700">
                            <tr>
                                @foreach (['machine_number', 'type', 'running_product', 'gross_weight', 'net_weight', 'order_number', 'product_code', 'required_quantity', 'current_quantity', 'yesterday_quantity_same_time', 'cavity_count', 'actual_cycle_time', 'utilization_last_24_hours', 'theoretical_daily_production', 'actual_production_last_24_hours', 'color_percentage', 'daily_color_consumption', 'next_activated_order', 'production_protocol'] as $column)
                                    <th style="top: var(--header-h, 7rem)" @class(['sticky z-30 bg-slate-200 py-2 shadow-[0_2px_0_0_rgb(241_245_249)]', 'rounded-l-md' => $loop->first, 'rounded-r-md' => $loop->last]) title="{{ $this->t($column) }}">{{ $this->t(in_array($column, ['type', 'gross_weight', 'net_weight', 'production_protocol'], true) ? $column : 'col_'.$column) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        @forelse ($this->machines->filter(fn ($machine) => $this->machineMatchesFilter($machine, $machineFilter)) as $machine)
                            @php($metrics = $machine->productionMetrics())
                            @php($runningOrder = $metrics->currentOrder())
                            @php($order = $runningOrder ?? $metrics->lastClosedOrder())
                            @php($nextOrder = $metrics->nextActivatedOrder())
                            @php($state = $this->machineState($machine))
                            @php($requestedStatus = $runningOrder?->requested_status)
                            @php($hasSpecialPermission = $runningOrder?->hasApprovedSpecialPermission() ?? false)
                            @php($shownMachineStatus = $runningOrder && ($runningOrder->hasPendingSpecialPermission() || $runningOrder->specialPermissionPauseCauses() !== []) ? 'stopped' : $machine->status)
                            <tbody wire:key="machine-{{ $machine->id }}">
                                <tr @class([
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
                                ]) wire:click="toggleMachineRow({{ $machine->id }})" wire:keydown.enter="toggleMachineRow({{ $machine->id }})" role="button" tabindex="0" aria-expanded="{{ $expandedMachineId === $machine->id ? 'true' : 'false' }}" title="{{ $runningOrder && $runningOrder->qm_approved_at === null ? $this->t('quality_not_approved') : $this->t('open_details') }}">
                                    <td class="rounded-l-md border-y border-l border-slate-200 bg-white px-2 py-2 font-bold text-slate-900 group-hover:border-teal-500 group-hover:bg-teal-50">{{ $machine->name }} @if ($hasSpecialPermission)<span class="block text-yellow-800" title="{{ $this->t('special_permission_active') }}">{{ $this->t('special_permission') }}</span>@endif</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">{{ $machine->type }}</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">@if ($runningOrder && $this->qualityCheckOverdue($runningOrder))<span class="mr-1 inline-flex h-4 w-4 items-center justify-center rounded-full bg-amber-400 text-[10px] font-black text-white" title="{{ $this->t('quality_check_overdue') }}" aria-label="{{ $this->t('quality_check_overdue') }}">!</span>@endif{{ $order?->product?->name ?? '-' }}</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">@if ($order?->measured_gross_weight !== null)<span @class(['font-bold text-red-600' => $order->measuredDeviates('gross_weight')]) title="{{ $this->t('theoretical') }}: {{ $order?->gross_weight ?? '-' }}">{{ $order->measured_gross_weight }}</span>@else<span class="text-slate-400" title="{{ $this->t('theoretical') }}">{{ $order?->gross_weight ?? '-' }}</span>@endif</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">@if ($order?->measured_net_weight !== null)<span @class(['font-bold text-red-600' => $order->measuredDeviates('net_weight')]) title="{{ $this->t('theoretical') }}: {{ $order?->net_weight ?? '-' }}">{{ $order->measured_net_weight }}</span>@else<span class="text-slate-400" title="{{ $this->t('theoretical') }}">{{ $order?->net_weight ?? '-' }}</span>@endif</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">{{ $order?->order_number ?? '-' }}</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">{{ $order?->product?->code ?? '-' }}</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">{{ $order ? number_format($order->quantity, 0, ',', ' ') : '-' }}</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">{{ $order ? number_format($order->current_quantity, 0, ',', ' ') : '-' }}</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">{{ $metrics->quantityAtYesterdaySameTime($order) ?? '-' }}</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">@if ($order?->mould?->hasClosedCavities())<span class="font-bold text-red-600" title="{{ $this->t('cavity_count') }}: {{ $order->mould->cavity_count }}">{{ $order->mould->active_cavityes }}</span>@else{{ $order?->mould?->cavity_count ?? '-' }}@endif</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">@if ($order?->measured_cycle_time !== null)<span @class(['font-bold text-red-600' => $order->measuredDeviates('cycle_time')]) title="{{ $this->t('theoretical') }}: {{ $order?->cycle_time === null ? '-' : number_format($order->cycle_time / 1000, 2, ',', ' ') }}">{{ number_format($order->measured_cycle_time / 1000, 2, ',', ' ') }}</span>@else<span class="text-slate-400" title="{{ $this->t('theoretical') }}">{{ $order?->cycle_time === null ? '-' : number_format($order->cycle_time / 1000, 2, ',', ' ') }}</span>@endif</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">{{ ($utilization = $metrics->utilizationLast24Hours($order)) === null ? '-' : number_format($utilization, 1, ',', ' ').'%' }}</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">{{ $metrics->theoreticalDailyProduction($order) ?? '-' }}</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">{{ $metrics->producedLast24Hours() ?? '-' }}</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">@if ($order?->measured_color_percentage !== null)<span @class(['font-bold text-red-600' => $order->measuredDeviates('color_percentage')]) title="{{ $this->t('theoretical') }}: {{ $order?->color_percentage === null ? '-' : number_format((float) $order->color_percentage, 2, ',', ' ').'%' }}">{{ number_format((float) $order->measured_color_percentage, 2, ',', ' ') }}%</span>@else<span class="text-slate-400" title="{{ $this->t('theoretical') }}">{{ $order?->color_percentage === null ? '-' : number_format((float) $order->color_percentage, 2, ',', ' ').'%' }}</span>@endif</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">{{ ($colorConsumption = $metrics->dailyColorConsumptionKg($order)) === null ? '-' : number_format($colorConsumption, 3, ',', ' ') }}</td>
                                    <td class="border-y border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">
                                        @if ($nextOrder)
                                            <span class="block font-semibold">{{ $nextOrder->order_number }}</span>
                                            <span class="block">{{$nextOrder->product?->name }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="rounded-r-md border-y border-r border-slate-200 bg-white px-2 py-2 group-hover:border-teal-500 group-hover:bg-teal-50">
                                        @if ($order)
                                            <button wire:click.stop="openProductionProtocol({{ $order->id }})" class="whitespace-nowrap rounded-md border border-slate-300 bg-white px-2 py-1 text-[11px] font-bold text-slate-700 hover:bg-slate-100">{{ $this->t('production_protocol') }}</button>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                                @if ($expandedMachineId === $machine->id && ($expanded = $this->expandedMachine))
                                    <tr wire:key="machine-expanded-{{ $machine->id }}">
                                        <td colspan="19" class="p-0">
                                            <div x-data="{ show: false }" x-init="$nextTick(() => show = true)" x-show="show" x-cloak
                                                x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="-translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                                                class="rounded-md border border-teal-200 border-l-4 border-l-teal-600 bg-slate-50 p-4 shadow-inner">
                                                <div class="mb-3 flex items-center justify-between gap-3">
                                                    <h3 class="text-base font-bold text-slate-900">{{ $expanded->name }} <span class="font-normal text-slate-500">· {{ $expanded->type }}</span></h3>
                                                    <button type="button" wire:click="toggleMachineRow({{ $machine->id }})" class="rounded-md px-2.5 py-1 text-xl leading-none text-slate-500 hover:bg-slate-200 hover:text-slate-800" aria-label="{{ $this->t('close') }}">&times;</button>
                                                </div>
                                                @include('partials.machine-detail-body', ['detail' => $expanded, 'inline' => true])
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        @empty
                            <tbody>
                                <tr>
                                    <td colspan="19" class="rounded-md bg-white p-8 text-center text-slate-500">{{ $this->t('no_machines') }}</td>
                                </tr>
                            </tbody>
                        @endforelse
                    </table>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:hidden">
                    @forelse ($this->machines->filter(fn ($machine) => $this->machineMatchesFilter($machine, $machineFilter)) as $machine)
                        @php($metrics = $machine->productionMetrics())
                        @php($runningOrder = $metrics->currentOrder())
                        @php($order = $runningOrder ?? $metrics->lastClosedOrder())
                        @php($state = $this->machineState($machine))
                        @php($requestedStatus = $runningOrder?->requested_status)
                        @php($hasSpecialPermission = $runningOrder?->hasApprovedSpecialPermission() ?? false)
                        <article wire:key="machine-card-{{ $machine->id }}" wire:click="openMachineDetail({{ $machine->id }})" wire:keydown.enter="openMachineDetail({{ $machine->id }})" role="button" tabindex="0" title="{{ $this->t('open_details') }}" @class([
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
                        ])>
                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-5">
                                <div>
                                    <h2 class="text-lg font-bold text-slate-900">{{ $machine->name }}</h2>
                                    <p class="text-sm text-slate-500">{{ $machine->type }}</p>
                                    @if ($hasSpecialPermission)<p class="text-xs font-bold text-yellow-800">{{ $this->t('special_permission_active') }}</p>@endif
                                </div>
                                <div class="flex items-center gap-2">
                                    <span @class(['rounded-full px-2.5 py-1 text-xs font-bold', $this->statusClass($shownMachineStatus)])>{{ $this->statusLabel($shownMachineStatus) }}</span>
                                </div>
                            </div>
                            <div class="p-5">
                                <dl class="grid grid-cols-2 gap-3 text-sm">
                                    <div><dt class="text-slate-500">{{ $this->t('machine_status_label') }}</dt><dd class="mt-0.5"><span @class(['inline-block rounded-full px-2.5 py-0.5 text-xs font-bold', $this->statusClass($shownMachineStatus)])>{{ $shownMachineStatus === 'active' ? $this->t('good') : $this->statusLabel($shownMachineStatus) }}</span>@if ($machine->problem_description && $machine->status !== 'active')<p class="mt-1 break-words text-xs text-slate-700">{{ $machine->problem_description }}</p>@endif</dd></div>
                                    <div><dt class="text-slate-500">{{ $this->t('mould_status_label') }}</dt><dd class="mt-0.5">@if ($order?->mould)<span @class(['inline-block rounded-full px-2.5 py-0.5 text-xs font-bold', $this->statusClass($order->mould->status)])>{{ $order->mould->status === 'active' ? $this->t('good') : $this->statusLabel($order->mould->status) }}</span>@if ($order->mould->problem_description && $order->mould->status !== 'active')<p class="mt-1 break-words text-xs text-slate-700">{{ $order->mould->problem_description }}</p>@endif @else<span class="font-semibold">-</span>@endif</dd></div>
                                </dl>
                                @if ($order)
                                    <div class="mt-5 rounded-lg border border-teal-100 bg-teal-50 p-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <p class="font-bold text-teal-950">{{ $this->t($runningOrder ? 'current_order' : 'last_order') }}</p>
                                                <p class="text-sm text-teal-800">{{ $order->order_number }} · {{ $order->product?->name ?? $this->t('no_products') }}</p>
                                            </div>
                                            @if ($runningOrder && $this->canManageOrders() && $this->shouldShowManageOrder($runningOrder))
                                                <button wire:click.stop="openOrderModal({{ $order->id }})" class="rounded-md bg-teal-700 px-3 py-1.5 text-xs font-bold text-white hover:bg-teal-800">{{ $this->t('manage') }}</button>
                                            @endif
                                        </div>
                                        @if (! $runningOrder)
                                            <p class="mt-2 text-xs font-semibold text-slate-600">{{ $this->t('status') }}: {{ $this->statusLabel($order->status) }}</p>
                                        @endif
                                        <div class="mt-4 flex justify-between text-sm"><span>{{ $this->t('current_quantity') }}</span><strong>{{ $order->current_quantity }} / {{ $order->quantity }} db</strong></div>
                                        @include('partials.production-progress-bar', ['order' => $order])
                                        <div class="mt-4 flex flex-wrap gap-2">
                                            <span @class(['rounded-full px-2.5 py-1 text-xs font-bold', $this->statusClass($this->qualityStatus($order))])>
                                                {{ $this->t('quality') }}: {{ $this->statusLabel($this->qualityStatus($order)) }}
                                            </span>
                                            @php($lastQualityCheck = $this->lastQualityCheckAt($order))
                                            <span @class(['rounded-full px-2.5 py-1 text-xs font-bold', 'bg-red-100 text-red-800' => $this->qualityCheckOverdue($order), 'bg-slate-100 text-slate-700' => ! $this->qualityCheckOverdue($order)])>
                                                {{ $lastQualityCheck ? $this->t('last_quality_check_at', ['time' => $lastQualityCheck->copy()->timezone(config('app.display_timezone'))->format('Y-m-d H:i:s')]) : $this->t('no_quality_check_yet') }}
                                            </span>
                                            @if ($runningOrder && $this->qualityCheckOverdue($runningOrder))
                                                <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-bold text-red-800">{{ $this->t('quality_check_overdue') }}</span>
                                            @endif
                                            @if ($runningOrder && $this->canCheckQuality())
                                                <button wire:click.stop="openQualityModal({{ $order->id }})" class="rounded-md border border-teal-300 bg-white px-3 py-1 text-xs font-bold text-teal-800 hover:bg-teal-100">{{ $this->t($this->isColorCheckOnly() ? 'color_check' : 'quality_check') }}</button>
                                            @endif
                                            <button wire:click.stop="openProductionProtocol({{ $order->id }})" class="rounded-md border border-slate-300 bg-white px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100">{{ $this->t('production_protocol') }}</button>
                                        </div>
                                    </div>
                                @else
                                    <p class="mt-5 rounded-lg bg-slate-50 p-4 text-sm text-slate-500">{{ $this->t('no_running_order') }}</p>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="rounded-xl bg-white p-8 text-center text-slate-500 sm:col-span-2">{{ $this->t('no_machines') }}</p>
                    @endforelse
                </div>

            </section>
        @elseif ($activeTab === 'machines' && $productionSection === 'colors')
            @include('partials.production-colors')
        @elseif ($activeTab === 'machines')
            <section>
                <h1 class="text-2xl font-bold text-slate-900">{{ $this->t($productionSection) }}</h1>
            </section>
        @elseif ($activeTab === 'notifications')
            <section wire:poll.15s class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h1 class="text-2xl font-bold text-slate-900">{{ $this->t('notifications') }}</h1>
                    @if ($this->unreadNotificationCount > 0)
                        <button wire:click="markNotificationsRead" class="text-sm font-semibold text-teal-700 hover:text-teal-900">{{ $this->t('mark_notifications_read') }}</button>
                    @endif
                </div>
                <ul class="mt-4 space-y-2">
                    @forelse ($this->notifications as $notification)
                        <li @class(['rounded-md px-3 py-2 text-sm', 'bg-teal-50 text-teal-900' => ! $notification->read_at, 'bg-slate-50 text-slate-600' => $notification->read_at])>
                            {{ $this->notificationText($notification->data) }}
                            <span class="ml-2 text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }}</span>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">{{ $this->t('no_notifications') }}</li>
                    @endforelse
                </ul>
            </section>
        @elseif ($activeTab === 'admin_tasks' && Auth::user()?->role === \App\Enums\Role::Admin)
            <section wire:poll.15s class="space-y-4">
                <h1 class="text-2xl font-bold text-slate-900">{{ $this->t('admin_tasks') }}</h1>
                @forelse ($this->specialPermissionRequests as $specialRequest)
                    <article wire:key="special-request-{{ $specialRequest->id }}" class="rounded-xl border border-orange-300 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-lg font-bold">{{ $this->t('special_permission') }}: {{ $specialRequest->product?->name }}</h2>
                            <time class="text-xs text-slate-500">{{ $specialRequest->created_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i') }}</time>
                        </div>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $this->t('requested_by') }}: {{ $specialRequest->requester?->name }}
                            @if ($specialRequest->order)
                                · {{ $specialRequest->order->order_number }} · {{ $specialRequest->order->machine?->name }}
                            @endif
                        </p>
                        <p class="mt-3 whitespace-pre-wrap text-sm">{{ $specialRequest->reason }}</p>
                        @if ($specialRequest->photos->isNotEmpty())
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($specialRequest->photos as $photo)
                                    <a href="{{ $photo->url() }}" target="_blank" rel="noopener"><img src="{{ $photo->url() }}" alt="{{ $photo->original_name }}" class="h-24 w-24 rounded-md border border-slate-200 object-cover"></a>
                                @endforeach
                            </div>
                        @endif
                        <label class="mt-4 block text-sm font-semibold">{{ $this->t('decision_note') }}
                            <input wire:model="decisionNotes.{{ $specialRequest->id }}" type="text" maxlength="500" class="mt-1 w-full rounded-md border-slate-300">
                        </label>
                        <div class="mt-3 flex gap-3">
                            <button wire:click="decideSpecialPermission({{ $specialRequest->id }}, true)" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700">{{ $this->t('approve') }}</button>
                            <button wire:click="decideSpecialPermission({{ $specialRequest->id }}, false)" class="rounded-md bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700">{{ $this->t('reject') }}</button>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl bg-white p-6 text-sm text-slate-500">{{ $this->t('no_special_requests') }}</p>
                @endforelse
            </section>
        @elseif ($activeTab === 'supply_requests' && $this->canViewTab('supply_requests'))
            <section class="space-y-5">
                <h1 class="text-2xl font-bold text-slate-900">{{ $this->t('supply_requests') }}</h1>
                <nav class="flex flex-wrap gap-2" aria-label="{{ $this->t('supply_requests') }}">
                    @foreach (['parts', 'external'] as $section)
                        <button type="button" wire:click="selectSupplySection('{{ $section }}')" @class([
                            'rounded-lg border px-4 py-2 text-sm font-semibold transition',
                            'border-teal-700 bg-teal-700 text-white' => $supplySection === $section,
                            'border-slate-200 bg-white text-slate-700 hover:border-teal-400 hover:bg-teal-50' => $supplySection !== $section,
                        ]) aria-pressed="{{ $supplySection === $section ? 'true' : 'false' }}">{{ $this->t('supply_section_'.$section) }}</button>
                    @endforeach
                </nav>
                @if ($supplySection === 'parts')
                    @include('partials.supply-requests')
                @else
                    @include('partials.external-work-requests')
                @endif
            </section>
        @elseif ($activeTab === 'maintenance')
            <section>
                <h1 class="mb-5 text-2xl font-bold text-slate-900">{{ $this->t('maintenance') }}</h1>
                <nav class="mb-4 flex flex-wrap gap-2" aria-label="{{ $this->t('maintenance') }}">
                    @foreach (['facility', 'machine', 'mould'] as $section)
                        <button type="button" wire:click="selectMaintenanceSection('{{ $section }}')" @class([
                            'rounded-lg border px-4 py-2 text-sm font-semibold transition',
                            'border-teal-700 bg-teal-700 text-white' => $maintenanceSection === $section,
                            'border-slate-200 bg-white text-slate-700 hover:border-teal-400 hover:bg-teal-50' => $maintenanceSection !== $section,
                        ]) aria-pressed="{{ $maintenanceSection === $section ? 'true' : 'false' }}">{{ $this->t('maintenance_section_'.$section) }}</button>
                    @endforeach
                </nav>
                @if ($maintenanceSection === 'facility')
                    @include('partials.facility-maintenance')
                @else
                    <p class="rounded-xl bg-white p-6 text-sm text-slate-500">{{ $this->t('log_placeholder') }}</p>
                @endif
            </section>
        @elseif ($activeTab === 'help')
            <section class="space-y-4">
                <h1 class="text-2xl font-bold text-slate-900">{{ $this->t('help') }}</h1>
                <nav class="flex flex-wrap gap-2" aria-label="{{ $this->t('help') }}">
                    @foreach (['about', 'todo'] as $section)
                        <button type="button" wire:click="selectHelpSection('{{ $section }}')" @class([
                            'rounded-lg border px-4 py-2 text-sm font-semibold transition',
                            'border-teal-700 bg-teal-700 text-white' => $helpSection === $section,
                            'border-slate-200 bg-white text-slate-700 hover:border-teal-400 hover:bg-teal-50' => $helpSection !== $section,
                        ]) aria-pressed="{{ $helpSection === $section ? 'true' : 'false' }}">{{ $this->t('help_section_'.$section) }}</button>
                    @endforeach
                </nav>
                @if ($helpSection === 'about')
                    <p class="text-sm text-slate-600">{{ $this->t('help_intro') }}</p>
                    @foreach (trans('dashboard.help_sections', [], $locale) as $section)
                        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            <h2 class="text-lg font-bold text-slate-900">{{ $section['title'] }}</h2>
                            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-relaxed text-slate-700">
                                @foreach ($section['items'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </article>
                    @endforeach
                @else
                    @include('partials.help-todo')
                @endif
            </section>
        @elseif ($activeTab === 'calculators')
            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <h1 class="mb-5 text-2xl font-bold text-slate-900">{{ $this->t('calculators') }}</h1>
                <button wire:click="openCalculator" class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-left text-sm font-bold text-slate-800 hover:border-teal-400 hover:bg-teal-50">{{ $this->t('production_time_calculator') }}</button>
            </section>
        @elseif ($activeTab === 'tasks')
            <section>
                <h1 class="mb-5 text-2xl font-bold text-slate-900">{{ $this->t('tasks') }}</h1>
                @if ($this->canDo(\App\Enums\Role::ASSIGN_ORDER))
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h2 class="text-lg font-bold">{{ $this->t('assignments') }}</h2>
                        <div class="mt-4 grid gap-3 md:grid-cols-2">
                            @forelse ($this->ordersForAssignment as $order)
                                <div wire:key="assignment-{{ $order->id }}" class="rounded-lg bg-slate-50 p-4">
                                    <p class="font-semibold">{{ $order->order_number }}</p>
                                    <p class="text-sm text-slate-500">{{ $order->machine?->name }} · {{ $order->product?->name }}</p>
                                    <p class="mt-1 text-sm">{{ $this->t('status') }}: {{ $this->statusLabel($order->status) }}</p>
                                    <label class="mt-3 block text-sm font-semibold">{{ $this->t('operator') }}
                                        <select wire:change="assignOperator({{ $order->id }}, $event.target.value)" class="mt-1 w-full rounded-md border-slate-300">
                                            <option value="">{{ $this->t('select_operator') }}</option>
                                            @foreach ($this->operators as $operator)
                                                <option value="{{ $operator->id }}" @selected($order->assigned_operator_id === $operator->id)>{{ $operator->name }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                </div>
                            @empty
                                <p class="text-sm text-slate-500 md:col-span-2">{{ $this->t('no_orders_to_assign') }}</p>
                            @endforelse
                        </div>
                    </div>
                @endif

                @if ($this->canDo(\App\Enums\Role::CHECK_COLOR))
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h2 class="text-lg font-bold">{{ $this->t('my_assignments') }}</h2>
                        <div class="mt-4 grid gap-3 md:grid-cols-2">
                            @forelse ($this->ordersForMyTasks as $order)
                                <div wire:key="my-assignment-{{ $order->id }}" class="rounded-lg bg-slate-50 p-4">
                                    <p class="font-semibold">{{ $order->order_number }}</p>
                                    <p class="text-sm text-slate-500">{{ $order->machine?->name }} · {{ $order->product?->name }}</p>
                                    <p class="mt-2 text-sm">{{ $this->t('status') }}: {{ $this->statusLabel($order->status) }}</p>
                                    <p class="mt-1 text-sm">{{ $this->t('current_quantity') }}: {{ $order->current_quantity }} / {{ $order->quantity }}</p>
                                    <button wire:click="startAssignedTask({{ $order->id }})" class="mt-3 rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white hover:bg-teal-800">{{ $this->t('start_task') }}</button>
                                </div>
                            @empty
                                <p class="text-sm text-slate-500 md:col-span-2">{{ $this->t('no_assignments') }}</p>
                            @endforelse
                        </div>
                    </div>
                @endif
            </section>
        @elseif ($activeTab === 'orders')
            <section>
                <h1 class="mb-5 text-2xl font-bold text-slate-900">{{ $this->t('orders') }}</h1>
                <nav class="mb-4 flex flex-wrap gap-2" aria-label="{{ $this->t('orders') }}">
                    @foreach (['active', 'interrupted', 'waiting', 'completed'] as $group)
                        <button
                            type="button"
                            wire:click="selectOrderGroup('{{ $group }}')"
                            @class([
                                'rounded-lg border px-4 py-2 text-sm font-semibold transition',
                                'border-teal-700 bg-teal-700 text-white' => $orderGroup === $group,
                                'border-slate-200 bg-white text-slate-700 hover:border-teal-400 hover:bg-teal-50' => $orderGroup !== $group,
                            ])
                            aria-pressed="{{ $orderGroup === $group ? 'true' : 'false' }}"
                        >
                            {{ $this->t('order_group_'.$group) }}
                            <span class="ml-1 rounded-full px-1.5 py-0.5 text-xs {{ $orderGroup === $group ? 'bg-white/20' : 'bg-slate-100' }}">{{ $this->ordersForViewingByStatus[$group]->count() }}</span>
                        </button>
                    @endforeach
                </nav>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold">{{ $this->t('order_group_'.$orderGroup) }}</h2>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">{{ $this->ordersForViewingByStatus[$orderGroup]->count() }}</span>
                    </div>
                    <div class="mt-4 grid gap-3 md:grid-cols-2">
                        @forelse ($this->ordersForViewingByStatus[$orderGroup] as $order)
                            <div wire:key="order-{{ $order->id }}" class="flex items-start justify-between gap-3 rounded-lg bg-slate-50 p-4">
                                <div>
                                    <p class="font-semibold">{{ $order->order_number }}</p>
                                    <p class="text-sm text-slate-500">{{ $order->machine?->name }} · {{ $order->product?->name }}</p>
                                    <p class="text-sm text-slate-600">{{ $this->t('status') }}: {{ $this->statusLabel($order->status) }}</p>
                                    @if ($order->requested_status)
                                        <p class="mt-1 text-sm font-semibold text-amber-800">{{ $this->t($order->requested_status === 'completed' ? 'completion_requested' : 'interruption_requested') }}</p>
                                    @endif
                                    @if ($order->assignedOperator)
                                        <p class="text-sm text-slate-600">{{ $this->t('operator') }}: {{ $order->assignedOperator->name }}</p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 flex-col gap-2">
                                    @if ($this->canDo(\App\Enums\Role::ACTIVATE_ORDER) && in_array($order->status, ['waiting', 'paused', 'interrupted'], true))
                                        <button wire:click="activateOrder({{ $order->id }})" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white hover:bg-teal-800">{{ $this->t($order->status === 'paused' ? 'resume' : 'activate') }}</button>
                                    @endif
                                    @if ($orderGroup === 'active' && $this->canManageOrders() && $this->shouldShowManageOrder($order))
                                        <button wire:click="openOrderModal({{ $order->id }})" class="rounded-md bg-amber-700 px-3 py-2 text-sm font-bold text-white hover:bg-amber-800">{{ $this->t($order->requested_status ? 'execute_order_action' : 'manage') }}</button>
                                    @endif
                                    <button wire:click="openProductionProtocol({{ $order->id }})" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">{{ $this->t('production_protocol') }}</button>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500 md:col-span-2">{{ $this->t('no_orders_in_group') }}</p>
                        @endforelse
                    </div>
                </div>
            </section>
        @elseif ($activeTab === 'moulds')
            <section>
                <h1 class="mb-5 text-2xl font-bold text-slate-900">{{ $this->t('moulds') }}</h1>
                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @forelse ($this->moulds as $mould)
                        <article wire:key="mould-{{ $mould->id }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="flex justify-between gap-3"><h2 class="font-bold text-slate-900">{{ $mould->name }}</h2><span @class(['rounded-full px-2.5 py-1 text-xs font-bold', $this->statusClass($mould->status)])>{{ $this->statusLabel($mould->status) }}</span></div>
                            <dl class="mt-4 space-y-2 text-sm"><div class="flex justify-between"><dt class="text-slate-500">{{ $this->t('number') }}</dt><dd>{{ $mould->number }}</dd></div><div class="flex justify-between"><dt class="text-slate-500">{{ $this->t('cavity_count') }}</dt><dd>{{ $mould->cavity_count ?? '-' }}</dd></div><div class="flex justify-between"><dt class="text-slate-500">{{ $this->t('opening') }}</dt><dd>{{ $mould->open_mm ?? '-' }} mm</dd></div></dl>
                            @if ($mould->products->isNotEmpty())<p class="mt-4 text-sm text-slate-600"><strong>{{ $this->t('product') }}:</strong> {{ $mould->products->pluck('name')->join(', ') }}</p>@endif
                            @if ($mould->problem_description)<p class="mt-3 text-sm text-red-700">{{ $mould->problem_description }}</p>@endif
                        </article>
                    @empty
                        <p class="rounded-xl bg-white p-8 text-center text-slate-500 md:col-span-2 xl:col-span-3">{{ $this->t('no_moulds') }}</p>
                    @endforelse
                </div>
            </section>
        @else
            <section>
                <h1 class="mb-5 text-2xl font-bold text-slate-900">{{ $this->t('products') }}</h1>
                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @forelse ($this->products as $product)
                        <article wire:key="product-{{ $product->id }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            <h2 class="font-bold text-slate-900">{{ $product->name }}</h2><p class="mt-1 text-sm text-slate-500">{{ $product->code }}</p>
                            <dl class="mt-4 space-y-2 text-sm"><div><dt class="text-slate-500">{{ $this->t('material') }}</dt><dd class="font-medium">{{ $product->material?->name ?? '-' }} {{ $product->material?->code ? '('.$product->material->code.')' : '' }}</dd></div><div><dt class="text-slate-500">{{ $this->t('color') }}</dt><dd class="font-medium">{{ $product->color?->name ?? '-' }} {{ $product->color?->code ? '('.$product->color->code.')' : '' }}</dd></div><div><dt class="text-slate-500">{{ $this->t('additives') }}</dt><dd class="font-medium">{{ $product->additives->pluck('name')->join(', ') ?: '-' }}</dd></div><div><dt class="text-slate-500">{{ $this->t('compatible_moulds') }}</dt><dd class="font-medium">{{ $product->moulds->pluck('name')->join(', ') ?: '-' }}</dd></div></dl>
                        </article>
                    @empty
                        <p class="rounded-xl bg-white p-8 text-center text-slate-500 md:col-span-2 xl:col-span-3">{{ $this->t('no_products') }}</p>
                    @endforelse
                </div>
            </section>
        @endif
    </main>

    @include('partials.footer')
    @if ($showSupplyModal)
        @include('partials.supply-request-form')
    @endif
    @if ($showExternalWorkForm)
        @include('partials.external-work-form')
    @endif
    @if ($showSupplySourceModal)
        @include('partials.supply-source-form')
    @endif
    @if ($mouldRepairLogId && ($logMould = $this->mouldRepairLog))
        <div wire:key="mould-repair-log-{{ $logMould->id }}" wire:click.self="closeMouldRepairLog" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4">
            <section wire:poll.15s role="dialog" aria-modal="true" aria-labelledby="mould-repair-log-title" class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-start justify-between gap-3 border-b-4 border-teal-600 px-5 py-4">
                    <div>
                        <h2 id="mould-repair-log-title" class="text-xl font-bold text-slate-900">{{ $this->t('mould_log') }}</h2>
                        <p class="text-sm text-slate-500">{{ $logMould->name }} ({{ $logMould->number }})</p>
                    </div>
                    <button type="button" wire:click="closeMouldRepairLog" class="rounded-md px-3 py-1 text-2xl leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-800" aria-label="{{ $this->t('close') }}">&times;</button>
                </div>
                @include('partials.log-tabs', ['selectAction' => 'selectMouldLogTab', 'currentTab' => $mouldLogTab])
                <div class="overflow-y-auto p-5">
                    @if ($mouldLogTab === 'warnings')
                        @include('partials.mould-log-warnings', ['mould' => $logMould])
                    @elseif ($mouldLogTab === 'maintenance')
                        <p class="text-sm text-slate-500">{{ $this->t('log_placeholder') }}</p>
                    @elseif ($mouldLogTab === 'notes')
                        @include('partials.mould-log-notes', ['mould' => $logMould])
                    @else
                        @include('partials.mould-log-repairs', ['mould' => $logMould])
                    @endif
                </div>
            </section>
        </div>
    @endif
    @if ($machineLogId && ($logMachine = $this->machineLog))
        <div wire:key="machine-log-{{ $logMachine->id }}" wire:click.self="closeMachineLog" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4">
            <section wire:poll.15s role="dialog" aria-modal="true" aria-labelledby="machine-log-title" class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-start justify-between gap-3 border-b-4 border-teal-600 px-5 py-4">
                    <div>
                        <h2 id="machine-log-title" class="text-xl font-bold text-slate-900">{{ $this->t('machine_log') }}</h2>
                        <p class="text-sm text-slate-500">{{ $logMachine->name }}</p>
                    </div>
                    <button type="button" wire:click="closeMachineLog" class="rounded-md px-3 py-1 text-2xl leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-800" aria-label="{{ $this->t('close') }}">&times;</button>
                </div>
                @include('partials.log-tabs', ['selectAction' => 'selectMachineLogTab', 'currentTab' => $machineLogTab])
                <div class="overflow-y-auto p-5">
                    @if (in_array($machineLogTab, ['repairs', 'warnings'], true))
                        @include('partials.machine-log-issues', ['machine' => $logMachine])
                    @else
                        <p class="text-sm text-slate-500">{{ $this->t('log_placeholder') }}</p>
                    @endif
                </div>
            </section>
        </div>
    @endif
    @if ($detailMachineId && ($detail = $this->detailMachine))
        <div wire:key="machine-detail-{{ $detail->id }}" wire:click.self="closeMachineDetail" class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/50 sm:items-center sm:p-4">
            <div class="flex max-h-[95vh] w-full max-w-3xl flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl sm:rounded-xl">
                <div class="flex items-start justify-between gap-3 border-b-4 border-teal-600 px-5 py-4">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">{{ $detail->name }}</h2>
                        <p class="text-sm text-slate-500">{{ $detail->type }}</p>
                    </div>
                    <button wire:click="closeMachineDetail" class="rounded-md px-3 py-1 text-2xl leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-800" aria-label="{{ $this->t('close') }}">&times;</button>
                </div>

                <div class="space-y-4 overflow-y-auto p-4 sm:p-5">
                    @include('partials.machine-detail-body', ['detail' => $detail])
                </div>
            </div>
        </div>
    @endif

    @if ($showCalculatorModal)
        @php($calcProduct = $calcProductId ? $this->products->firstWhere('id', $calcProductId) : null)
        @php($calcMinutes = $this->calculatedProductionMinutes())
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4">
            <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl bg-white p-5 shadow-xl sm:p-6">
                <h2 class="text-xl font-bold">{{ $this->t('production_time_calculator') }}</h2>
                <div class="mt-5 grid gap-4">
                    <label class="text-sm font-semibold">{{ $this->t('product') }}
                        <select wire:model.live="calcProductId" class="mt-1 w-full rounded-md border-slate-300">
                            <option value="">{{ $this->t('select_product') }}</option>
                            @foreach ($this->products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->code }})</option>
                            @endforeach
                        </select>
                    </label>
                    @if ($calcProduct)
                        @if ($calcProduct->moulds->count() > 1)
                            <label class="text-sm font-semibold">{{ $this->t('select_mould') }}
                                <select wire:model.live="calcMouldId" class="mt-1 w-full rounded-md border-slate-300">
                                    @foreach ($calcProduct->moulds as $mould)
                                        <option value="{{ $mould->id }}">{{ $mould->name }} ({{ $mould->number }})</option>
                                    @endforeach
                                </select>
                            </label>
                        @endif
                        <div class="grid grid-cols-2 gap-3">
                            <label class="text-sm font-semibold">{{ $this->t('cavity_count') }}<input wire:model.live.debounce.400ms="calcCavities" type="number" min="1" class="mt-1 w-full rounded-md border-slate-300"></label>
                            <label class="text-sm font-semibold">{{ $this->t('cycle_time_seconds') }}<input wire:model.live.debounce.400ms="calcCycleSeconds" type="number" min="0" step="0.01" class="mt-1 w-full rounded-md border-slate-300"></label>
                        </div>
                        <p class="-mt-2 text-xs text-slate-500">{{ $this->t('calc_not_saved_hint') }}</p>
                        <label class="text-sm font-semibold">{{ $this->t('production_quantity') }}<input wire:model.live.debounce.400ms="calcQuantity" type="number" min="1" class="mt-1 w-full rounded-md border-slate-300"></label>
                        <div class="rounded-lg bg-teal-50 p-4 text-sm text-teal-900">
                            @if ($calcMinutes !== null)
                                <div class="font-semibold">{{ $this->t('calc_result') }}</div>
                                <div class="mt-1 text-xl font-bold">{{ intdiv($calcMinutes, 1440) }} {{ $this->t('calc_days') }}, {{ intdiv($calcMinutes % 1440, 60) }} {{ $this->t('calc_hours') }}, {{ $calcMinutes % 60 }} {{ $this->t('calc_minutes') }}</div>
                            @else
                                {{ $this->t('calc_missing_data') }}
                            @endif
                        </div>
                    @endif
                </div>
                <div class="mt-6 flex justify-end"><button wire:click="$set('showCalculatorModal', false)" class="rounded-md bg-slate-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('close') }}</button></div>
            </div>
        </div>
    @endif

    @if ($showOrderModal)
        <div wire:click.self="closeOrderModal" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4">
            <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl bg-white p-5 shadow-xl sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-xl font-bold">{{ $this->t('manage_order') }}</h2>
                    <button wire:click="closeOrderModal" type="button" aria-label="{{ $this->t('close') }}" class="rounded-md px-2 py-1 text-2xl font-bold leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-700">&times;</button>
                </div>
                @if ($this->isProgrammer())
                    @if ($orderRequestedStatus)
                        <p class="mt-5 rounded-md border border-amber-400 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-950" role="status">
                            {{ $this->t($orderRequestedStatus === 'completed' ? 'completion_requested' : 'interruption_requested') }}
                        </p>
                    @else
                        <div class="mt-5 grid gap-3">
                            <button wire:click="requestOrderClosure('completed')" class="rounded-md border border-teal-900 bg-teal-700 px-4 py-3 text-sm font-bold text-white shadow-md transition-colors hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">{{ $this->t('request_completion') }}</button>
                            <button wire:click="requestOrderClosure('interrupted')" class="rounded-md border border-rose-900 bg-rose-700 px-4 py-3 text-sm font-bold text-white shadow-md transition-colors hover:bg-rose-800 focus:outline-none focus:ring-2 focus:ring-rose-700 focus:ring-offset-2">{{ $this->t('request_interruption') }}</button>
                        </div>
                    @endif
                @else
                    @if ($this->isAdmin() && ! $orderRequestedStatus)
                        <div class="mt-5 grid gap-3">
                            <button wire:click="requestOrderClosure('completed')" class="rounded-md border border-teal-900 bg-teal-700 px-4 py-3 text-sm font-bold text-white shadow-md transition-colors hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">{{ $this->t('request_completion') }}</button>
                            <button wire:click="requestOrderClosure('interrupted')" class="rounded-md border border-rose-900 bg-rose-700 px-4 py-3 text-sm font-bold text-white shadow-md transition-colors hover:bg-rose-800 focus:outline-none focus:ring-2 focus:ring-rose-700 focus:ring-offset-2">{{ $this->t('request_interruption') }}</button>
                        </div>
                    @elseif ($orderRequestedStatus)
                        <p class="mt-5 rounded-md border border-amber-400 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-950" role="status">
                            {{ $this->t($orderRequestedStatus === 'completed' ? 'completion_requested' : 'interruption_requested') }}
                        </p>
                    @endif
                    <div class="mt-5 grid gap-4">
                        <label class="text-sm font-semibold">{{ $this->t('status') }}
                            @if ($this->isAdmin())
                            <select wire:model.live="orderStatus" class="mt-1 w-full rounded-md border-slate-300">
                                <option value="in_progress">{{ $this->t('in_progress') }}</option>
                                <option value="paused">{{ $this->t('paused') }}</option>
                                <option value="completed">{{ $this->t('completed') }}</option>
                                <option value="interrupted">{{ $this->t('interrupted') }}</option>
                            </select>
                            @else
                                <div class="mt-1 rounded-md border border-slate-300 bg-slate-50 px-3 py-2">
                                    {{ $this->t(match ($orderRequestedStatus) {
                                        'completed' => 'execute_completion_request',
                                        'interrupted' => 'execute_interruption_request',
                                        default => 'complete_order_normally',
                                    }) }}
                                </div>
                            @endif
                        </label>
                        <label class="text-sm font-semibold">{{ $this->t('current_quantity') }}<input wire:model="currentQuantity" type="number" min="0" class="mt-1 w-full rounded-md border-slate-300"></label>
                        @if (in_array($orderStatus, ['completed', 'interrupted'], true))
                            <label class="text-sm font-semibold">{{ $this->t('good_quantity') }}<input wire:model="goodQuantity" type="number" min="0" class="mt-1 w-full rounded-md border-slate-300"></label>
                            <label class="text-sm font-semibold">{{ $this->t('bad_quantity') }}<input wire:model="badQuantity" type="number" min="0" class="mt-1 w-full rounded-md border-slate-300"></label>
                        @endif
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <button wire:click="$set('showOrderModal', false)" class="rounded-md px-4 py-2 text-sm font-bold text-slate-600">{{ $this->t('cancel') }}</button>
                        <button wire:click="saveOrder" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('save') }}</button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if ($showProtocolModal && ($protocolOrder = \App\Models\Order::query()->find($protocolOrderId)))
        @php($protocol = $protocolOrder->production_protocol ?? [])
        @php($entries = collect($protocol['entries'] ?? [])->sortByDesc(fn (array $entry) => $entry['timestamp'] ?? ''))
        <div class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4">
            <div class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-start justify-between gap-3 border-b-4 border-teal-600 px-5 py-4">
                    <div>
                        <h2 class="text-xl font-bold">{{ $this->t('production_protocol') }} · {{ $protocolOrder->order_number }}</h2>
                        <p class="text-sm text-slate-500">{{ $protocolOrder->machine?->name }} · {{ $protocolOrder->product?->name }}</p>
                    </div>
                    <button wire:click="$set('showProtocolModal', false)" class="rounded-md px-3 py-1 text-2xl leading-none text-slate-500 hover:bg-slate-100" aria-label="{{ $this->t('close') }}">&times;</button>
                </div>

                <div class="space-y-5 overflow-y-auto p-5">
                    <section>
                        <h3 class="font-bold">{{ $this->t('protocol_entries') }}</h3>
                        <ol class="mt-3 space-y-3">
                            @forelse ($entries as $entry)
                                @php($appearance = $this->protocolEntryAppearance(data_get($entry, 'entry_type', 'note'), data_get($entry, 'meta.quality_status')))
                                <li wire:key="protocol-entry-{{ $protocolOrder->id }}-{{ $loop->index }}" class="rounded-r-lg {{ $appearance['container'] }} p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-2">
                                            <span class="flex h-7 w-7 items-center justify-center rounded-full text-sm font-bold {{ $appearance['badge'] }}" aria-hidden="true">{{ $appearance['icon'] }}</span>
                                            <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $appearance['badge'] }}">{{ $this->t('protocol_type_'.data_get($entry, 'entry_type', 'note')) }}</span>
                                        </span>
                                        <time class="text-sm text-slate-600">{{ \Illuminate\Support\Carbon::parse(data_get($entry, 'timestamp'))->timezone(config('app.display_timezone'))->format('Y-m-d H:i:s') }}</time>
                                    </div>
                                    <p class="mt-2 whitespace-pre-wrap text-sm">{{ data_get($entry, 'note', '') }}</p>
                                    @if ($changes = data_get($entry, 'meta.changes'))
                                        <ul class="mt-2 space-y-1 rounded-md bg-white/70 p-2 text-sm">
                                            @foreach ($changes as $change)
                                                @php($unit = ['cycle_time' => ' s', 'color_percentage' => ' %'][$change['field']] ?? '')
                                                <li><span class="font-semibold">{{ $this->t('measured_'.$change['field']) }}:</span> {{ $change['from'] === null ? '–' : $change['from'].$unit }} → <strong>{{ $change['to'].$unit }}</strong></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if ($specialRequestId = data_get($entry, 'meta.special_permission_request_id'))
                                        @foreach ($this->specialRequestPhotos((int) $specialRequestId) as $photo)
                                            <a href="{{ $photo->url() }}" target="_blank" rel="noopener" class="mt-2 mr-3 inline-block text-sm font-semibold text-teal-700 underline">📷 {{ $this->t('open_photo') }} {{ $loop->iteration }}</a>
                                        @endforeach
                                    @endif
                                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
                                        <span>{{ $this->t('signed_by') }}: {{ data_get($entry, 'signed_by', $this->t('unknown_signer')) }}</span>
                                        <span>{{ $this->t('current_quantity') }}: {{ data_get($entry, 'current_quantity', $protocolOrder->current_quantity) }}</span>
                                    </div>
                                </li>
                            @empty
                                <li class="rounded-lg bg-slate-50 p-4 text-sm text-slate-500">{{ $this->t('no_protocol_entries') }}</li>
                            @endforelse
                        </ol>
                    </section>

                    <section class="rounded-lg border border-slate-200 p-4">
                        <h3 class="font-bold">{{ $this->t('add_protocol_entry') }}</h3>
                        <div class="mt-3 grid gap-3">
                            <label class="text-sm font-semibold">{{ $this->t('protocol_entry_type') }}
                                <select wire:model.live="protocolEntryType" class="mt-1 w-full rounded-md border-slate-300">
                                    @php($openProblems = array_filter($this->openProblems($protocolOrder), fn ($problem, $target) => $this->canResolveProblem($target), ARRAY_FILTER_USE_BOTH))
                                    @foreach (['note', 'parameter_change', 'machine_issue', 'mould_issue', 'other', 'resolved'] as $type)
                                        @continue($type === 'resolved' && empty($openProblems))
                                        <option value="{{ $type }}">{{ $this->t('protocol_type_'.$type) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @if ($protocolEntryType === 'resolved' && ! empty($openProblems))
                                <label class="text-sm font-semibold">{{ $this->t('protocol_resolve_which') }}
                                    <select wire:model="protocolResolveTarget" class="mt-1 w-full rounded-md border-slate-300">
                                        <option value="">{{ $this->t('select_issue') }}</option>
                                    @foreach ($openProblems as $target => $problem)
                                        <option value="{{ $target }}">{{ $problem['label'] }} · {{ $this->statusLabel($problem['status']) }} — {{ $problem['description'] }}</option>
                                    @endforeach
                                    </select>
                                    @error('protocolResolveTarget')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                                </label>
                            @endif
                            @if (in_array($protocolEntryType, ['machine_issue', 'mould_issue', 'other'], true))
                                <label class="flex items-center gap-2 text-sm font-semibold">
                                    <input type="checkbox" wire:model="protocolStopsProduction" class="rounded border-slate-300">
                                    {{ $this->t('protocol_stops_production') }}
                                </label>
                                <p class="-mt-2 text-xs text-slate-500">{{ $this->t('protocol_stops_production_hint') }}</p>
                            @endif
                            @if ($protocolEntryType === 'mould_issue' && Auth::user()->role->allows(\App\Enums\Role::CHANGE_CAVITIES))
                                <label class="flex items-center gap-2 text-sm font-semibold">
                                    <input type="checkbox" wire:model.live="protocolChangesCavities" class="rounded border-slate-300">
                                    {{ $this->t('protocol_change_cavities') }}
                                </label>
                                @if ($protocolChangesCavities)
                                    <label class="text-sm font-semibold">{{ $this->t('protocol_active_cavities') }} ({{ $this->t('cavity_count') }}: {{ $protocolOrder->mould?->cavity_count ?? '-' }})
                                        <input type="number" wire:model="protocolActiveCavities" min="1" max="{{ $protocolOrder->mould?->cavity_count }}" class="mt-1 w-full rounded-md border-slate-300">
                                        @error('protocolActiveCavities')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                                    </label>
                                @endif
                            @endif
                            <label class="text-sm font-semibold">{{ $this->t('current_quantity') }} ({{ $this->t('protocol_current_quantity_hint', ['last' => $protocolOrder->current_quantity, 'max' => $protocolOrder->quantity]) }})
                                <input type="number" wire:model="protocolCurrentQuantity" min="{{ $protocolOrder->current_quantity }}" max="{{ $protocolOrder->quantity }}" class="mt-1 w-full rounded-md border-slate-300">
                                @error('protocolCurrentQuantity')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                            </label>
                            <label class="text-sm font-semibold">{{ $this->t($protocolEntryType === 'resolved' ? 'resolution_description' : 'protocol_entry_note') }}
                                <textarea wire:model="protocolEntryNote" rows="3" maxlength="2000" class="mt-1 w-full rounded-md border-slate-300"></textarea>
                                @error('protocolEntryNote')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                            </label>
                        </div>
                        <div class="mt-4 flex justify-end gap-3">
                            <button wire:click="$set('showProtocolModal', false)" class="rounded-md px-4 py-2 text-sm font-bold text-slate-600">{{ $this->t('cancel') }}</button>
                            <button wire:click="addProductionProtocolEntry" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('save') }}</button>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    @endif

    @if ($showMeasuredModal)
        @php($measuredOrder = \App\Models\Order::query()->find($measuredOrderId))
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4">
            <form wire:submit="saveMeasuredData" class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl bg-white p-5 shadow-xl sm:p-6">
                <h2 class="text-xl font-bold">{{ $this->t('measured_data') }}</h2>
                <div class="mt-5 grid gap-4">
                    <label class="text-sm font-semibold">{{ $this->t('actual_cycle') }} (s)<input wire:model="measuredCycleSeconds" type="number" step="0.01" min="0" class="mt-1 w-full rounded-md border-slate-300">@error('measuredCycleSeconds')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    <label class="text-sm font-semibold">{{ $this->t('net_weight') }} (g)<input wire:model="measuredNetWeight" type="number" step="0.001" min="0" class="mt-1 w-full rounded-md border-slate-300">@error('measuredNetWeight')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    <label class="text-sm font-semibold">{{ $this->t('gross_weight') }} (g)<input wire:model="measuredGrossWeight" type="number" step="0.001" min="0" class="mt-1 w-full rounded-md border-slate-300">@error('measuredGrossWeight')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    <label class="text-sm font-semibold">{{ $this->t('color_percentage') }} (%)<input wire:model="measuredColorPercentage" type="number" step="0.01" min="0" class="mt-1 w-full rounded-md border-slate-300">@error('measuredColorPercentage')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                </div>
                <label class="mt-4 block text-sm font-semibold">{{ $this->t('current_quantity') }} ({{ $this->t('protocol_current_quantity_hint', ['last' => $measuredOrder?->current_quantity, 'max' => $measuredOrder?->quantity]) }})<input wire:model="measuredCurrentQuantity" type="number" min="{{ $measuredOrder?->current_quantity }}" max="{{ $measuredOrder?->quantity }}" class="mt-1 w-full rounded-md border-slate-300">@error('measuredCurrentQuantity')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <div class="mt-5 flex justify-end gap-3">
                    <button type="button" wire:click="$set('showMeasuredModal', false)" class="rounded-md px-4 py-2 text-sm font-bold text-slate-600">{{ $this->t('cancel') }}</button>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('save') }}</button>
                </div>
            </form>
        </div>
    @endif

    @if ($showQualityModal)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4">
            <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl bg-white p-5 shadow-xl sm:p-6">
                <h2 class="text-xl font-bold">{{ $this->t($this->isColorCheckOnly() ? 'record_color_check' : 'record_quality_check') }}</h2>
                <div class="mt-5 grid gap-4">
                    <label class="text-sm font-semibold">{{ $this->t('result') }}
                        <select wire:model.live="qualityStatus" class="mt-1 w-full rounded-md border-slate-300">
                            <option value="good">{{ $this->t('good') }}</option>
                            <option value="warning">{{ $this->t('warning') }}</option>
                            <option value="quality_issue">{{ $this->t('quality_issue') }}</option>
                            @if ($this->canRequestSpecialPermission())
                                <option value="special_permission">{{ $this->t('request_special_permission') }}</option>
                            @endif
                        </select>
                    </label>
                    <label class="text-sm font-semibold">{{ $this->t('current_quantity') }}
                        <input wire:model="currentQuantity" wire:input="$set('quantityWarning', '')" type="number" min="0" class="mt-1 w-full rounded-md border-slate-300">
                    </label>
                    @if ($quantityWarning !== '')
                        <div class="rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900" role="alert">
                            <p class="font-semibold">{{ $quantityWarning }}</p>
                            <p class="mt-1">{{ $this->t('quantity_confirm_question') }}</p>
                            <div class="mt-3 flex gap-2">
                                <button wire:click="saveQualityCheck(true)" class="rounded-md bg-amber-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-amber-700">{{ $this->t('quantity_confirm_yes') }}</button>
                                <button wire:click="$set('quantityWarning', '')" class="rounded-md border border-amber-400 px-3 py-1.5 text-xs font-bold text-amber-900">{{ $this->t('quantity_confirm_edit') }}</button>
                            </div>
                        </div>
                    @endif
                    @if ($qualityStatus !== 'good' && $qualityStatus !== 'special_permission')
                        <div wire:key="quality-problem-fields-{{ $qualityStatus }}" class="grid gap-4">-{{ $qualityStatus }}" class="grid gap-4">
                            <label class="text-sm font-semibold">{{ $this->t('problem_type') }}
                                <select wire:model="qualityProblemType" class="mt-1 w-full rounded-md border-slate-300">
                                    @foreach ($this->qualityProblemTypes() as $problemType)
                                        <option value="{{ $problemType }}">{{ $this->t($problemType) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="text-sm font-semibold">{{ $this->t('problem_reason') }}
                                <textarea wire:model="qualityProblemNote" rows="3" placeholder="{{ $this->t('problem_reason_placeholder') }}" class="mt-1 w-full rounded-md border-slate-300"></textarea>
                                @error('qualityProblemNote')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                            </label>
                        </div>
                    @endif
                    @if ($qualityStatus === 'special_permission' && $this->canRequestSpecialPermission())
                        <div wire:key="special-permission-fields" class="rounded-md border border-orange-300 bg-orange-50 p-3">
                            <label class="block text-sm font-semibold">{{ $this->t('special_reason') }}
                                <textarea wire:model="specialReason" rows="3" class="mt-1 w-full rounded-md border-slate-300"></textarea>
                                @error('specialReason')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                            </label>
                            <label class="mt-3 block text-sm font-semibold">{{ $this->t('special_photos') }}
                                <input wire:model="specialPhotos" type="file" multiple accept="image/*" class="mt-1 block w-full text-sm">
                                @error('specialPhotos.*')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                                @error('specialPhotos')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                            </label>
                            <div wire:loading wire:target="specialPhotos" class="mt-1 text-xs text-slate-500">{{ $this->t('uploading') }}</div>
                        </div>
                    @endif
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button wire:click="$set('showQualityModal', false)" class="rounded-md px-4 py-2 text-sm font-bold text-slate-600">{{ $this->t('cancel') }}</button>
                    <button wire:click="saveQualityCheck" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('record') }}</button>
                </div>
            </div>
        </div>
    @endif
    @endguest
</div>