<section wire:poll.15s class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-bold text-slate-900">{{ $this->t('external_work_title') }}</h2>
        @if ($this->canCreateExternalWorkRequest())
            <button type="button" wire:click="openExternalWorkForm" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-bold text-white">{{ $this->t('external_work_new') }}</button>
        @endif
    </div>
    @forelse ($this->externalWorkRequests as $request)
        @php($cardColor = match ($request->status) {
            'coordinator_review' => 'border-amber-300 bg-amber-50',
            'manager_review' => 'border-orange-300 bg-orange-50',
            'in_progress' => 'border-blue-300 bg-blue-50',
            'completed' => 'border-emerald-300 bg-emerald-50',
            default => 'border-slate-200 bg-white',
        })
        <article wire:key="external-work-{{ $request->id }}" class="rounded-xl border p-5 shadow-sm {{ $cardColor }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-bold">#{{ $request->id }} · {{ $this->t('external_work_status_'.$request->status) }}</h3>
                <time class="text-xs text-slate-500">{{ $request->created_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i') }}</time>
            </div>
            <p class="mt-1 text-xs text-slate-500">{{ $this->t('requested_by') }}: {{ $request->requester?->name ?? '-' }}</p>
            <p class="mt-3 whitespace-pre-wrap text-sm"><strong>{{ $this->t('external_work_asset') }}:</strong> {{ $this->t('external_work_asset_'.$request->asset_type) }} · {{ $request->machine?->name ?? $request->asset_name }}</p>
            <p class="mt-1 text-sm"><strong>{{ $this->t('external_work_company') }}:</strong> {{ $request->company }}</p>
            <p class="mt-3 whitespace-pre-wrap text-sm"><strong>{{ $this->t('external_work_problem') }}:</strong> {{ $request->description }}</p>
            @if ($request->status === 'completed')
                <p class="mt-3 text-sm"><strong>{{ $this->t('external_work_visit_date') }}:</strong> {{ $request->visit_date?->format('Y-m-d') ?? '-' }}</p>
                <p class="mt-3 whitespace-pre-wrap text-sm"><strong>{{ $this->t('external_work_resolution') }}:</strong> {{ $request->resolution }}</p>
                <p class="mt-1 text-sm"><strong>{{ $this->t('external_work_duration') }}:</strong> {{ $request->duration_minutes }} {{ $this->t('repair_minutes') }}</p>
            @endif
            <div class="mt-4 flex flex-wrap gap-2">
                @if ($this->canForwardExternalWorkRequest($request))
                    <button type="button" wire:click="forwardExternalWorkRequest({{ $request->id }})" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('external_work_forward') }}</button>
                @endif
                @if ($this->canStartExternalWorkRequest($request))
                    <button type="button" wire:click="startExternalWorkRequest({{ $request->id }})" wire:loading.attr="disabled" class="rounded-md bg-teal-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('external_work_start') }}</button>
                @endif
                @if ($this->canResolveExternalWorkRequest($request))
                    <button type="button" wire:click="openExternalWorkResolution({{ $request->id }})" class="rounded-md bg-emerald-700 px-3 py-2 text-sm font-bold text-white">{{ $this->t('external_work_resolve') }}</button>
                @endif
            </div>
            <details class="mt-4 text-sm">
                <summary class="cursor-pointer font-semibold">{{ $this->t('supply_history') }}</summary>
                <ol class="mt-2 space-y-2">
                    @foreach ($request->events as $event)
                        <li class="rounded-md bg-white/70 p-2">
                            <span class="font-semibold">{{ $this->t('external_work_event_'.$event->action) }}</span>
                            · {{ $event->user?->name ?? '-' }} · {{ $event->created_at->timezone(config('app.display_timezone'))->format('Y-m-d H:i') }}
                            @if ($event->note)<p class="whitespace-pre-wrap">{{ $event->note }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </details>
        </article>
    @empty
        <p class="rounded-xl bg-white p-6 text-sm text-slate-500">{{ $this->t('external_work_empty') }}</p>
    @endforelse
    <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h3 class="text-lg font-bold text-slate-900">{{ $this->t('external_work_report') }}</h3>
        <div class="grid gap-3 md:grid-cols-3">
            <label class="block text-sm font-semibold">{{ $this->t('external_work_report_from') }}
                <input wire:model.live="externalWorkReportFrom" type="date" class="mt-1 w-full rounded-md border-slate-300">
            </label>
            <label class="block text-sm font-semibold">{{ $this->t('external_work_report_to') }}
                <input wire:model.live="externalWorkReportTo" type="date" class="mt-1 w-full rounded-md border-slate-300">
            </label>
            <label class="block text-sm font-semibold">{{ $this->t('external_work_report_company') }}
                <select wire:model.live="externalWorkReportCompany" class="mt-1 w-full rounded-md border-slate-300">
                    <option value="">{{ $this->t('external_work_report_all_companies') }}</option>
                    @foreach ($this->externalWorkReportCompanies as $company)
                        <option value="{{ $company }}">{{ $company }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        @php($reportRequests = $this->externalWorkReportRequests)
        <p class="text-sm font-semibold text-slate-700">
            {{ $this->t('external_work_report_summary', ['count' => $reportRequests->count(), 'minutes' => $reportRequests->sum('duration_minutes')]) }}
        </p>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[800px] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                        <th class="px-3 py-2">{{ $this->t('external_work_visit_date') }}</th>
                        <th class="px-3 py-2">{{ $this->t('external_work_company') }}</th>
                        <th class="px-3 py-2">{{ $this->t('external_work_asset') }}</th>
                        <th class="px-3 py-2">{{ $this->t('external_work_problem') }}</th>
                        <th class="px-3 py-2">{{ $this->t('external_work_resolution') }}</th>
                        <th class="px-3 py-2">{{ $this->t('external_work_duration') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportRequests as $reportRequest)
                        <tr wire:key="external-work-report-{{ $reportRequest->id }}" class="border-b border-slate-100 align-top">
                            <td class="whitespace-nowrap px-3 py-2">{{ $reportRequest->visit_date->format('Y-m-d') }}</td>
                            <td class="px-3 py-2">{{ $reportRequest->company }}</td>
                            <td class="px-3 py-2">{{ $this->t('external_work_asset_'.$reportRequest->asset_type) }} · {{ $reportRequest->machine?->name ?? $reportRequest->asset_name }}</td>
                            <td class="whitespace-pre-wrap px-3 py-2">{{ $reportRequest->description }}</td>
                            <td class="whitespace-pre-wrap px-3 py-2">{{ $reportRequest->resolution }}</td>
                            <td class="whitespace-nowrap px-3 py-2">{{ $reportRequest->duration_minutes }} {{ $this->t('repair_minutes') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-4 text-slate-500">{{ $this->t('external_work_report_empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</section>
