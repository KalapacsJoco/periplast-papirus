<?php

namespace App\Support;

use App\Models\Color;
use App\Models\Machine;
use Illuminate\Support\Facades\DB;

class ColorUsageSynchronizer
{
    public function sync(): void
    {
        $insideTransaction = DB::transactionLevel() > 0;
        $this->synchronize();

        if ($insideTransaction) {
            DB::afterCommit(fn () => $this->synchronize());
        }
    }

    private function synchronize(): void
    {
        DB::transaction(function (): void {
            $colors = Color::query()->orderBy('id')->lockForUpdate()->get(['id', 'code']);
            $machines = Machine::query()->with([
                'orders' => fn ($query) => $query->whereIn('status', ['in_progress', 'paused'])->orderBy('date')->orderBy('id'),
                'orders.mould',
                'orders.product',
                'orders.specialPermissionRequests',
            ])->get();

            $codes = [];
            $ids = [];
            foreach ($machines as $machine) {
                $order = $machine->productionMetrics()->currentOrder();
                if (! $order || $order->status !== 'in_progress') {
                    continue;
                }
                $order->setRelation('machine', $machine);
                if (! $order->canRunProduction() || $order->specialPermissionBlocksRestart()) {
                    continue;
                }
                if (filled($order->color)) {
                    $codes[] = $order->color;
                } elseif ($order->product?->color_id !== null) {
                    $ids[] = $order->product->color_id;
                }
            }

            $usedIds = $colors->filter(fn (Color $color): bool => in_array($color->id, $ids, true) || in_array($color->code, $codes, true))->modelKeys();
            Color::query()->where('in_use', true)->whereNotIn('id', $usedIds)->update(['in_use' => false]);
            Color::query()->where('in_use', false)->whereIn('id', $usedIds)->update(['in_use' => true]);
        }, 5);
    }
}
