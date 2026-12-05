<section wire:poll.15s>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-900">{{ $this->t('colors') }}</h1>
        <label class="text-sm font-semibold text-slate-700">
            {{ $this->t('color_barrel_filter') }}
            <select wire:model.live="colorBarrelFilter" class="ml-2 rounded-md border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="all">{{ $this->t('color_barrel_all') }}</option>
                <option value="barrel">{{ $this->t('color_in_barrel') }}</option>
                <option value="shelf">{{ $this->t('color_not_in_barrel') }}</option>
            </select>
        </label>
    </div>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($this->productionColors as $color)
            <article wire:key="production-color-{{ $color->id }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 class="font-bold text-slate-900">{{ $color->name }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $this->t('product_code') }}: {{ $color->code }}</p>
                <p class="mt-2 text-sm font-semibold text-slate-700">{{ $this->t($color->in_barrel ? 'color_in_barrel' : 'color_not_in_barrel') }}</p>
                @if ($color->place)<p class="mt-1 text-sm text-slate-500">{{ $this->t('color_place') }}: {{ $color->place }}</p>@endif
            </article>
        @empty
            <p class="rounded-xl bg-white p-6 text-sm text-slate-500 sm:col-span-2 xl:col-span-3">{{ $this->t('color_no_active') }}</p>
        @endforelse
    </div>
</section>
