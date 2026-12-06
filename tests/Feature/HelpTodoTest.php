<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\TodoItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HelpTodoTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_role_can_create_and_edit_shared_tasks(): void
    {
        $firstUser = User::factory()->create(['role' => Role::Operator]);
        $item = TodoItem::create([
            'description' => 'Original task',
            'status' => 'not_started',
            'created_by' => $firstUser->id,
        ]);

        foreach (Role::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);
            Livewire::actingAs($user)->test('production-dashboard')
                ->call('selectTab', 'help')
                ->assertSee('A programról')
                ->call('selectHelpSection', 'todo')
                ->assertSee('ToDo')
                ->call('openTodoForm')
                ->set('todoDescription', 'New task '.$role->value)
                ->call('saveTodoItem')
                ->assertHasNoErrors()
                ->assertSee('New task '.$role->value)
                ->call('openTodoForm', $item->id)
                ->set('todoDescription', 'Edited by '.$role->value)
                ->set('todoStatus', 'in_progress')
                ->call('saveTodoItem')
                ->assertHasNoErrors();

            $this->assertDatabaseHas('todo_items', [
                'description' => 'New task '.$role->value,
                'status' => 'not_started',
                'created_by' => $user->id,
            ]);
            $this->assertDatabaseHas('todo_items', [
                'id' => $item->id,
                'description' => 'Edited by '.$role->value,
                'status' => 'in_progress',
                'created_by' => $firstUser->id,
            ]);
        }

        Livewire::actingAs($firstUser)->test('production-dashboard')
            ->call('selectTab', 'help')
            ->call('selectHelpSection', 'todo')
            ->assertSee('Edited by purchaser')
            ->call('openTodoForm', $item->id)
            ->set('todoStatus', 'completed')
            ->call('saveTodoItem')
            ->assertHasNoErrors()
            ->assertSee('Befejezve');
        $this->assertSame('completed', $item->fresh()->status);
    }

    public function test_invalid_task_data_is_not_saved(): void
    {
        $user = User::factory()->create(['role' => Role::Operator]);
        $component = Livewire::actingAs($user)->test('production-dashboard')
            ->call('openTodoForm')
            ->set('todoDescription', '   ')
            ->call('saveTodoItem')
            ->assertHasErrors(['todoDescription' => 'required'])
            ->set('todoDescription', str_repeat('a', 2001))
            ->call('saveTodoItem')
            ->assertHasErrors(['todoDescription' => 'max'])
            ->set('todoDescription', 'Valid task')
            ->set('todoStatus', 'invalid')
            ->call('saveTodoItem')
            ->assertHasErrors(['todoStatus']);

        $this->assertDatabaseCount('todo_items', 0);
    }

    public function test_guest_cannot_create_or_edit_tasks(): void
    {
        $item = TodoItem::create(['description' => 'Task', 'status' => 'not_started']);

        Livewire::test('production-dashboard')->call('openTodoForm', $item->id)->assertForbidden();
        Livewire::test('production-dashboard')
            ->set('todoDescription', 'Unauthorized')
            ->call('saveTodoItem')->assertForbidden();
        $this->assertDatabaseCount('todo_items', 1);
        $this->assertSame('Task', $item->fresh()->description);
    }
}
