<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Machine;
use App\Models\Mould;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\MachineRepairNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MachineRepairWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_machine_has_a_blue_background_even_when_mould_stops_the_order(): void
    {
        $operator = User::factory()->create(['role' => Role::Operator]);
        $machine = Machine::create(['name' => 'Setup machine', 'type' => 'Test', 'status' => 'setup']);
        $stopped = Machine::create(['name' => 'Stopped machine', 'type' => 'Test', 'status' => 'stopped']);
        $mould = Mould::create(['name' => 'Standby mould', 'number' => 'TEST', 'status' => 'standby']);
        $product = Product::create(['name' => 'Product', 'code' => 'TEST']);
        $order = Order::factory()->create([
            'machine_id' => $machine->id, 'mould_id' => $mould->id, 'product_id' => $product->id,
            'status' => 'in_progress', 'activated_at' => null, 'requested_status' => 'interrupted',
            'qm_approved_at' => null, 'production_protocol' => [],
        ]);

        $dashboard = Livewire::actingAs($operator)->test('production-dashboard');
        $this->assertSame('stopped', $dashboard->instance()->machineState($dashboard->instance()->machines->find($machine->id)));
        [$row, $card] = $this->machineClasses($dashboard->html(), $machine->id);
        $this->assertStringContainsString('[&>td]:bg-blue-50', $row);
        $this->assertStringNotContainsString('[&>td]:bg-red-50', $row);
        $this->assertStringNotContainsString('[&>td]:bg-rose-100', $row);
        $this->assertStringContainsString('[&>td]:!border-red-600', $row);
        $this->assertStringContainsString('bg-blue-50', $card);
        $this->assertStringNotContainsString('bg-red-50', $card);
        $this->assertStringNotContainsString('bg-rose-100', $card);
        $this->assertStringContainsString('!border-red-600', $card);

        [$stoppedRow, $stoppedCard] = $this->machineClasses($dashboard->html(), $stopped->id);
        $this->assertStringContainsString('[&>td]:bg-red-50', $stoppedRow);
        $this->assertStringContainsString('bg-red-50', $stoppedCard);

        $order->update(['qm_approved_at' => now(), 'requested_status' => null]);
        $dashboard = Livewire::actingAs($operator)->test('production-dashboard');
        [$row, $card] = $this->machineClasses($dashboard->html(), $machine->id);
        $this->assertStringContainsString('[&>td]:bg-blue-50', $row);
        $this->assertStringNotContainsString('[&>td]:!border-red-600', $row);
        $this->assertStringContainsString('[&>td:first-child]:border-l-blue-500', $row);
        $this->assertStringNotContainsString('[&>td:first-child]:border-l-red-500', $row);
        $this->assertStringContainsString('bg-blue-50', $card);
        $this->assertStringNotContainsString('!border-red-600', $card);
        $this->assertStringContainsString('border-blue-300', $card);
        $this->assertStringNotContainsString('border-red-300', $card);
    }

    public function test_reports_from_machine_log_use_the_existing_issue_workflow(): void
    {
        Notification::fake();
        $operator = User::factory()->create(['role' => Role::Operator]);
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        [$machine, $order] = $this->equipment();

        $log = Livewire::actingAs($operator)->test('production-dashboard')
            ->call('openMachineLog', $machine->id)
            ->call('selectMachineLogTab', 'warnings')
            ->assertSee('Új figyelmeztetés vagy hibabejelentés')
            ->call('reportEquipmentIssue', 'machine')->assertHasErrors(['equipmentIssueDescription'])
            ->set('equipmentIssueDescription', 'Valve warning')
            ->call('reportEquipmentIssue', 'machine')->assertHasNoErrors()
            ->assertSee('Valve warning');

        $warning = $machine->issues()->firstOrFail();
        $this->assertNull($warning->order_id);
        $this->assertSame($operator->id, $warning->reported_by);
        $this->assertSame('warning', $machine->fresh()->status);
        $this->assertSame('in_progress', $order->fresh()->status);
        Notification::assertSentTo($coordinator, MachineRepairNotification::class);

        $log->set('equipmentIssueType', 'fault')
            ->set('equipmentIssueDescription', 'Broken pump')
            ->call('reportEquipmentIssue', 'machine')->assertHasNoErrors()
            ->assertSee('Broken pump');
        $this->assertSame('stopped', $machine->fresh()->status);
        $this->assertSame('paused', $order->fresh()->status);

        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('dismissMachineIssue', $warning->id)->assertHasNoErrors();
        $this->assertSame('stopped', $machine->fresh()->status);
    }

    public function test_machine_log_reports_work_without_an_order_and_require_permission(): void
    {
        Notification::fake();
        $machine = Machine::create(['name' => 'Standalone', 'type' => 'Test', 'status' => 'active']);
        $operator = User::factory()->create(['role' => Role::Operator]);
        $programmer = User::factory()->create(['role' => Role::Programmer]);

        Livewire::actingAs($operator)->test('production-dashboard')
            ->set('equipmentIssueDescription', 'Missing log')
            ->call('reportEquipmentIssue', 'machine')->assertStatus(422);
        Livewire::actingAs($operator)->test('production-dashboard')
            ->call('openMachineLog', $machine->id)
            ->set('equipmentIssueDescription', 'Invalid type')
            ->set('equipmentIssueType', 'invalid')
            ->call('reportEquipmentIssue', 'machine')->assertHasErrors(['equipmentIssueType']);

        Livewire::actingAs($programmer)->test('production-dashboard')
            ->call('openMachineLog', $machine->id)->call('selectMachineLogTab', 'warnings')
            ->assertDontSee('Új figyelmeztetés vagy hibabejelentés')
            ->set('equipmentIssueDescription', 'Not allowed')
            ->call('reportEquipmentIssue', 'machine')->assertForbidden();
        $this->assertSame(0, $machine->issues()->count());

        Livewire::actingAs($operator)->test('production-dashboard')
            ->call('openMachineLog', $machine->id)
            ->set('equipmentIssueDescription', 'Standalone fault')
            ->set('equipmentIssueType', 'fault')
            ->call('reportEquipmentIssue', 'machine')->assertHasNoErrors();
        $this->assertSame('stopped', $machine->fresh()->status);
        $this->assertNull($machine->issues()->firstOrFail()->order_id);
    }

    public function test_report_is_visible_and_coordinator_can_dismiss_it(): void
    {
        Notification::fake();
        $operator = User::factory()->create(['role' => Role::Operator]);
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        [$machine, $order] = $this->equipment();
        $this->report($operator, $order, 'Leaking valve');
        $issue = $machine->issues()->firstOrFail();
        $this->assertSame('warning', $machine->fresh()->status);
        $this->assertSame($order->id, $issue->order_id);
        Notification::assertSentTo($coordinator, MachineRepairNotification::class, fn ($notification) => $notification->toArray($coordinator)['event'] === 'machine_issue_reported');
        Livewire::actingAs($operator)->test('production-dashboard')->call('dismissMachineIssue', $issue->id)->assertForbidden();
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('openMachineLog', $machine->id)->assertSee('Leaking valve')
            ->call('dismissMachineIssue', $issue->id)->assertHasNoErrors()->assertSee('Leaking valve');
        $this->assertSame('dismissed', $issue->fresh()->status);
        $this->assertSame('active', $machine->fresh()->status);
    }

    public function test_assigned_team_repairs_and_tests_with_failure_and_reassignment(): void
    {
        Notification::fake();
        $operator = User::factory()->create(['role' => Role::Operator]);
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $repairer = User::factory()->create(['role' => Role::Reparation]);
        $maintenance = User::factory()->create(['role' => Role::Maintenance]);
        [$machine, $order] = $this->equipment();
        $this->report($operator, $order, 'Broken pump', true);
        $issue = $machine->issues()->firstOrFail();
        $this->assertSame('paused', $order->fresh()->status);
        Livewire::actingAs($operator)->test('production-dashboard')
            ->set("machineRepairDescriptions.$issue->id", 'Fix pump')->set("machineRepairPriorities.$issue->id", 1)
            ->set("machineRepairRoles.$issue->id", 'reparation')->call('assignMachineRepair', $issue->id)->assertForbidden();
        $this->assign($coordinator, $issue->id, 'reparation');
        Notification::assertSentTo($repairer, MachineRepairNotification::class, fn ($notification) => $notification->toArray($repairer)['event'] === 'machine_repair_requested');
        Notification::assertNotSentTo($maintenance, MachineRepairNotification::class, fn ($notification) => $notification->toArray($maintenance)['event'] === 'machine_repair_requested');
        Livewire::actingAs($maintenance)->test('production-dashboard')->call('setMachineRepairWorkStatus', $issue->id, 'in_progress')->assertForbidden();
        $this->finish($repairer, $issue->id, 'First attempt');
        Livewire::actingAs($operator)->test('production-dashboard')
            ->call('testMachineRepair', $issue->id, false)->assertHasErrors(["machineRepairTestNotes.$issue->id"])
            ->set("machineRepairTestNotes.$issue->id", 'Still broken')
            ->call('testMachineRepair', $issue->id, false)->assertHasNoErrors();
        $this->assertSame('failed', $issue->fresh()->status);
        $this->assertSame('stopped', $machine->fresh()->status);
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->set("machineRepairReopenRoles.$issue->id", 'maintenance')
            ->call('reopenMachineRepair', $issue->id)->assertHasNoErrors();
        $this->finish($maintenance, $issue->id, 'Second attempt');
        Livewire::actingAs($operator)->test('production-dashboard')->call('testMachineRepair', $issue->id, true)->assertHasNoErrors();
        $this->assertSame('completed', $issue->fresh()->status);
        $this->assertSame('active', $machine->fresh()->status);
        $this->assertSame('in_progress', $order->fresh()->status);
        $this->assertSame(['First attempt', 'Second attempt'], $issue->attempts()->orderBy('id')->pluck('description')->all());
        Livewire::actingAs($operator)->test('production-dashboard')
            ->call('openMachineLog', $machine->id)->assertSee('Second attempt')->assertSee('Still broken');
    }

    public function test_new_report_during_repair_survives_and_manual_resolution_is_blocked(): void
    {
        Notification::fake();
        $operator = User::factory()->create(['role' => Role::Operator]);
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        $repairer = User::factory()->create(['role' => Role::Reparation]);
        [$machine, $order] = $this->equipment();
        $this->report($operator, $order, 'Old issue');
        $first = $machine->issues()->firstOrFail();
        $this->assign($coordinator, $first->id, 'reparation');
        $this->report($operator, $order->fresh(), 'New issue', true);
        $second = $machine->issues()->latest('id')->firstOrFail();
        try {
            $machine->fresh()->update(['status' => 'active']);
            $this->fail('Open repairs must block manual reactivation.');
        } catch (ValidationException) {
            $this->assertSame('stopped', $machine->fresh()->status);
        }
        try {
            $machine->fresh()->update(['status' => 'setup']);
            $this->fail('Open repairs must block setup.');
        } catch (ValidationException) {
            $this->assertSame('stopped', $machine->fresh()->status);
        }
        $this->finish($repairer, $first->id, 'Old issue fixed');
        Livewire::actingAs($operator)->test('production-dashboard')->call('testMachineRepair', $first->id, true)->assertHasNoErrors();
        $this->assertSame('stopped', $machine->fresh()->status);
        $this->assertSame('New issue', $machine->fresh()->problem_description);
        $this->assertSame('paused', $order->fresh()->status);
        Livewire::actingAs($coordinator)->test('production-dashboard')->call('dismissMachineIssue', $second->id)->assertHasNoErrors();
        $this->assertSame('active', $machine->fresh()->status);
        $this->assertSame('in_progress', $order->fresh()->status);
    }

    public function test_preexisting_machine_stop_is_not_cleared_by_dismissing_a_new_warning(): void
    {
        Notification::fake();
        $operator = User::factory()->create(['role' => Role::Operator]);
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        [$machine, $order] = $this->equipment();
        $machine->update(['status' => 'stopped', 'problem_description' => 'Earlier fault']);
        $this->report($operator, $order->fresh(), 'New warning');
        $this->assertSame('stopped', $machine->fresh()->status);
        Livewire::actingAs($coordinator)->test('production-dashboard')
            ->call('dismissMachineIssue', $machine->issues()->firstOrFail()->id)->assertHasNoErrors();
        $this->assertSame('stopped', $machine->fresh()->status);
        $this->assertSame('Earlier fault', $machine->fresh()->problem_description);
    }

    public function test_api_machine_issue_is_logged_atomically_and_can_stop_production(): void
    {
        Notification::fake();
        config(['services.api_key' => 'test-api-key']);
        $coordinator = User::factory()->create(['role' => Role::Coordinator]);
        [$machine, $order] = $this->equipment();
        $this->withHeader('X-API-Key', 'test-api-key')->postJson("/api/orders/$order->id/protocol-entry", [
            'current_quantity' => 0, 'entry_type' => 'machine_issue', 'note' => 'API fault',
            'meta' => ['stops_production' => true],
        ])->assertOk();
        $issue = $machine->issues()->firstOrFail();
        $this->assertSame('API fault', $issue->description);
        $this->assertNull($issue->reported_by);
        $this->assertSame('stopped', $machine->fresh()->status);
        $this->assertSame('paused', $order->fresh()->status);
        Notification::assertSentTo($coordinator, MachineRepairNotification::class, fn ($notification) => $notification->toArray($coordinator)['actor'] === 'API');

        $this->withHeader('X-API-Key', 'test-api-key')->postJson("/api/orders/$order->id/protocol-entry", [
            'current_quantity' => 0, 'entry_type' => 'machine_issue',
        ])->assertUnprocessable()->assertJsonValidationErrors('note');
        $this->assertSame(1, $machine->issues()->count());
    }

    private function equipment(): array
    {
        $machine = Machine::create(['name' => 'Machine', 'type' => 'Test', 'status' => 'active']);
        $product = Product::create(['name' => 'Product', 'code' => 'TEST']);
        $mould = Mould::create(['name' => 'Mould', 'number' => 'TEST', 'status' => 'active']);
        $order = Order::factory()->create([
            'machine_id' => $machine->id, 'mould_id' => $mould->id, 'product_id' => $product->id,
            'status' => 'in_progress', 'production_protocol' => [],
        ]);

        return [$machine, $order];
    }

    private function machineClasses(string $html, int $machineId): array
    {
        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($document);
        $row = $xpath->query('//*[name()="tbody" and @*[name()="wire:key" and .="machine-'.$machineId.'"]]/tr')->item(0);
        $card = $xpath->query('//*[name()="article" and @*[name()="wire:key" and .="machine-card-'.$machineId.'"]]')->item(0);
        $this->assertNotNull($row);
        $this->assertNotNull($card);

        return [$row->getAttribute('class'), $card->getAttribute('class')];
    }

    private function report(User $user, Order $order, string $note, bool $stop = false): void
    {
        Livewire::actingAs($user)->test('production-dashboard')
            ->set('protocolOrderId', $order->id)->set('protocolEntryType', 'machine_issue')
            ->set('protocolEntryNote', $note)->set('protocolCurrentQuantity', $order->current_quantity)
            ->set('protocolStopsProduction', $stop)->call('addProductionProtocolEntry')->assertHasNoErrors();
    }

    private function assign(User $user, int $id, string $role): void
    {
        Livewire::actingAs($user)->test('production-dashboard')
            ->set("machineRepairDescriptions.$id", 'Fix machine')->set("machineRepairPriorities.$id", 1)
            ->set("machineRepairRoles.$id", $role)->call('assignMachineRepair', $id)->assertHasNoErrors();
    }

    private function finish(User $user, int $id, string $description): void
    {
        Livewire::actingAs($user)->test('production-dashboard')
            ->call('setMachineRepairWorkStatus', $id, 'in_progress')
            ->set("machineRepairWorkDescriptions.$id", $description)
            ->set("machineRepairHours.$id", 0)->set("machineRepairMinutes.$id", 20)
            ->call('finishMachineRepair', $id)->assertHasNoErrors();
    }
}
