<section wire:poll.15s class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-900">{{ $this->t('supply_requests') }}</h1>
        @if ($this->canCreateSupplyRequest())
            <button type="button" wire:click="openSupplyRequestForm" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('supply_new') }}</button>
        @endif
    </div>
    @forelse ($this->supplyRequests as $supply)
        <article wire:key="supply-{{ $supply->id }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-bold">#{{ $supply->id }} · {{ $this->t('supply_status_'.$supply->status) }}</h2>
                <time class="text-xs text-slate-500">{{ $supply->created_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i') }}</time>
            </div>
            <p class="mt-1 text-xs text-slate-500">{{ $this->t('requested_by') }}: {{ $supply->requester?->name ?? '-' }}</p>
            <p class="mt-3 whitespace-pre-wrap text-sm">{{ $supply->description }}</p>
            <p class="mt-2 text-sm">{{ $this->t('supply_item_number') }}: {{ $supply->item_number ?? '-' }} · {{ $this->t('supply_quantity') }}: {{ $supply->quantity }}</p>
            @if ($supply->return_reason)
                <p class="mt-3 rounded-md bg-amber-50 p-3 text-sm text-amber-900"><strong>{{ $this->t('supply_return_reason') }}:</strong> {{ $supply->return_reason }}</p>
            @endif
            @if ($supply->photos->isNotEmpty())
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($supply->photos as $photo)
                        <a href="{{ $photo->url() }}" target="_blank" rel="noopener"><img src="{{ $photo->url() }}" alt="{{ $photo->original_name }}" class="h-24 w-24 rounded-md border border-slate-200 object-cover"></a>
                    @endforeach
                </div>
            @endif
            <div class="mt-4 flex flex-wrap gap-2">
                @if ($this->canReviewSupplyRequest($supply))
                    <button type="button" wire:click="editSupplyRequest({{ $supply->id }})" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('supply_review') }}</button>
                @endif
                @if ($this->canAdvanceSupplyRequest() && $supply->status === 'approved')
                    <button type="button" wire:click="advanceSupplyRequest({{ $supply->id }}, 'ordered')" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('supply_mark_ordered') }}</button>
                @elseif ($this->canAdvanceSupplyRequest() && $supply->status === 'ordered')
                    <button type="button" wire:click="advanceSupplyRequest({{ $supply->id }}, 'received')" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('supply_mark_received') }}</button>
                @endif
            </div>
            <details class="mt-4 text-sm">
                <summary class="cursor-pointer font-semibold">{{ $this->t('supply_history') }}</summary>
                <ol class="mt-2 space-y-2">
                    @foreach ($supply->events as $event)
                        <li class="rounded-md bg-slate-50 p-2">
                            <span class="font-semibold">{{ $this->t('supply_event_'.$event->action) }}</span>
                            · {{ $event->user?->name ?? '-' }} · {{ $event->created_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i') }}
                            <p class="whitespace-pre-wrap">{{ $event->description }} · {{ $this->t('supply_item_number') }}: {{ $event->item_number ?? '-' }} · {{ $this->t('supply_quantity') }}: {{ $event->quantity }}</p>
                            @if ($event->note)<p class="whitespace-pre-wrap">{{ $event->note }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </details>
        </article>
    @empty
        <p class="rounded-xl bg-white p-6 text-sm text-slate-500">{{ $this->t('supply_empty') }}</p>
    @endforelse
</section>
