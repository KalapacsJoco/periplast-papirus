<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">{{ $this->t('todo_intro') }}</p>
        <button type="button" wire:click="openTodoForm" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('todo_new') }}</button>
    </div>

    @if ($showTodoForm)
        <div wire:key="todo-form-{{ $todoItemId ?? 'new' }}" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4">
            <form wire:submit="saveTodoItem" role="dialog" aria-modal="true" aria-labelledby="todo-form-title" class="max-h-[90vh] w-full max-w-2xl space-y-4 overflow-y-auto rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 id="todo-form-title" class="text-lg font-bold">{{ $this->t($todoItemId === null ? 'todo_new' : 'todo_edit') }}</h2>
                <label class="block text-sm font-semibold">{{ $this->t('todo_description') }}
                    <textarea wire:model="todoDescription" maxlength="2000" rows="4" required class="mt-1 w-full rounded-md border-slate-300"></textarea>
                    @error('todoDescription')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-semibold">{{ $this->t('status') }}
                    <select wire:model="todoStatus" class="mt-1 w-full rounded-md border-slate-300">
                        @foreach (['not_started', 'in_progress', 'completed'] as $status)
                            <option value="{{ $status }}">{{ $this->t('todo_status_'.$status) }}</option>
                        @endforeach
                    </select>
                    @error('todoStatus')<span class="text-red-600">{{ $message }}</span>@enderror
                </label>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('save') }}</button>
                    <button type="button" wire:click="$set('showTodoForm', false)" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold">{{ $this->t('cancel') }}</button>
                </div>
            </form>
        </div>
    @endif

    @forelse ($this->todoItems as $item)
        <article wire:key="todo-item-{{ $item->id }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span @class([
                        'rounded-full px-2.5 py-1 text-xs font-bold',
                        'bg-slate-100 text-slate-700' => $item->status === 'not_started',
                        'bg-blue-100 text-blue-800' => $item->status === 'in_progress',
                        'bg-emerald-100 text-emerald-800' => $item->status === 'completed',
                    ])>{{ $this->t('todo_status_'.$item->status) }}</span>
                    <p class="mt-3 whitespace-pre-wrap text-sm text-slate-800">{{ $item->description }}</p>
                    <p class="mt-3 text-xs text-slate-500">{{ $this->t('todo_created_by') }}: {{ $item->creator?->name ?? '-' }} · {{ $item->created_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i') }}</p>
                </div>
                <button type="button" wire:click="openTodoForm({{ $item->id }})" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold">{{ $this->t('todo_edit') }}</button>
            </div>
        </article>
    @empty
        <p class="rounded-xl bg-white p-6 text-sm text-slate-500">{{ $this->t('todo_empty') }}</p>
    @endforelse
</div>
