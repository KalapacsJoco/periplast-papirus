<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Colors\Pages\EditColor;
use App\Models\Color;
use App\Models\Machine;
use App\Models\Mould;
use App\Models\Order;
use App\Models\Product;
use App\Models\SpecialPermissionRequest;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductionColorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_color_remains_in_use_until_the_last_machine_stops_using_it(): void
    {
        $color = Color::create(['name' => 'Green', 'code' => 'GREEN']);
        $this->assertFalse($color->fresh()->in_use);
        $this->assertFalse($color->fresh()->in_barrel);

        [$first, $firstMachine] = $this->runningOrder($color);
        [$second, $secondMachine] = $this->runningOrder($color);
        $this->assertTrue($color->fresh()->in_use);
        $first->update(['status' => 'paused']);
        $this->assertTrue($color->fresh()->in_use);
        $secondMachine->update(['status' => 'setup']);
        $this->assertFalse($color->fresh()->in_use);
        $first->update(['status' => 'in_progress']);
        $this->assertTrue($color->fresh()->in_use);
        $firstMachine->update(['status' => 'stopped']);
        $this->assertFalse($color->fresh()->in_use);
        $secondMachine->update(['status' => 'active']);
        $this->assertTrue($color->fresh()->in_use);
        $second->delete();
        $this->assertFalse($color->fresh()->in_use);
    }

    public function test_order_color_takes_precedence_over_the_product_and_queued_orders_are_excluded(): void
    {
        $default = Color::create(['name' => 'Default', 'code' => 'DEFAULT']);
        $selected = Color::create(['name' => 'Selected', 'code' => 'SELECTED']);
        $replacement = Color::create(['name' => 'Replacement', 'code' => 'REPLACEMENT']);
        [$order, $machine, $product, $mould] = $this->runningOrder($default, ['color' => 'SELECTED']);
        $this->assertFalse($default->fresh()->in_use);
        $this->assertTrue($selected->fresh()->in_use);

        Order::factory()->create([
            'machine_id' => $machine->id, 'mould_id' => $mould->id, 'product_id' => $product->id,
            'color' => 'REPLACEMENT', 'status' => 'in_progress', 'activated_at' => now(),
            'task_started_at' => null, 'production_protocol' => [],
        ]);
        $this->assertFalse($replacement->fresh()->in_use);
        $order->update(['color' => null]);
        $this->assertFalse($selected->fresh()->in_use);
        $this->assertTrue($default->fresh()->in_use);
        $product->update(['color_id' => $replacement->id]);
        $this->assertFalse($default->fresh()->in_use);
        $this->assertTrue($replacement->fresh()->in_use);
        $mould->update(['status' => 'needs_repair']);
        $this->assertFalse($replacement->fresh()->in_use);
    }

    public function test_colors_page_filters_only_colors_used_in_production(): void
    {
        $operator = User::factory()->create(['role' => Role::Operator]);
        $barrel = Color::create(['name' => 'Barrel green', 'code' => 'BARREL', 'in_barrel' => true]);
        $shelf = Color::create(['name' => 'Shelf blue', 'code' => 'SHELF', 'in_barrel' => false, 'is_active' => false]);
        Color::create(['name' => 'Unused red', 'code' => 'UNUSED', 'in_barrel' => true]);
        $this->runningOrder($barrel);
        $this->runningOrder($shelf);

        $dashboard = Livewire::actingAs($operator)->test('production-dashboard')
            ->call('selectProductionSection', 'colors')
            ->assertSee('Barrel green')->assertSee('Shelf blue')->assertDontSee('Unused red')
            ->set('colorBarrelFilter', 'barrel')
            ->assertSee('Barrel green')->assertDontSee('Shelf blue')
            ->set('colorBarrelFilter', 'shelf')
            ->assertSee('Shelf blue')->assertDontSee('Barrel green')
            ->call('selectLanguage', 'de')
            ->assertSee('Nicht im Fass');

        $dashboard->set('colorBarrelFilter', 'invalid')->assertStatus(422);
    }

    public function test_usage_tracks_started_orders_and_special_permission_blocks(): void
    {
        $color = Color::create(['name' => 'Violet', 'code' => 'VIOLET']);
        [$order, , $product] = $this->runningOrder($color, ['activated_at' => now(), 'task_started_at' => null]);
        $this->assertFalse($color->fresh()->in_use);

        $order->update(['task_started_at' => now()]);
        $this->assertTrue($color->fresh()->in_use);
        $request = SpecialPermissionRequest::create([
            'product_id' => $product->id, 'order_id' => $order->id,
            'reason' => 'Quality decision', 'status' => 'pending',
        ]);
        $this->assertFalse($color->fresh()->in_use);
        $request->update(['status' => 'approved']);
        $this->assertTrue($color->fresh()->in_use);
        $order->update(['production_protocol' => ['quality_status' => 'quality_issue']]);
        $this->assertFalse($color->fresh()->in_use);
    }

    public function test_barrel_can_be_changed_in_filament_without_overwriting_usage(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $color = Color::create(['name' => 'Editable', 'code' => 'EDIT']);
        $this->runningOrder($color);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::actingAs($admin)->test(EditColor::class, ['record' => $color->getRouteKey()])
            ->fillForm(['name' => 'Editable', 'code' => 'EDIT', 'is_active' => true, 'in_barrel' => true])
            ->call('save')->assertHasNoFormErrors();
        $this->assertTrue($color->fresh()->in_barrel);
        $this->assertTrue($color->fresh()->in_use);
    }

    private function runningOrder(Color $color, array $attributes = []): array
    {
        $machine = Machine::create(['name' => 'Machine '.$color->code.' '.Machine::count(), 'type' => 'Test', 'status' => 'active']);
        $mould = Mould::create(['name' => 'Mould '.$color->code.' '.Mould::count(), 'number' => 'M-'.Mould::count(), 'status' => 'active']);
        $product = Product::create(['name' => 'Product '.$color->code.' '.Product::count(), 'code' => 'P-'.Product::count(), 'color_id' => $color->id]);
        $order = Order::factory()->create(array_merge([
            'machine_id' => $machine->id, 'mould_id' => $mould->id, 'product_id' => $product->id,
            'status' => 'in_progress', 'activated_at' => null, 'production_protocol' => [],
        ], $attributes));

        return [$order, $machine, $product, $mould];
    }
}
