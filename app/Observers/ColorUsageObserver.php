<?php

namespace App\Observers;

use App\Models\Color;
use App\Models\Machine;
use App\Models\Mould;
use App\Models\Order;
use App\Models\Product;
use App\Models\SpecialPermissionRequest;
use App\Support\ColorUsageSynchronizer;
use Illuminate\Database\Eloquent\Model;

class ColorUsageObserver
{
    public function saved(Model $model): void
    {
        $fields = match (true) {
            $model instanceof Order => ['status', 'machine_id', 'mould_id', 'product_id', 'color', 'activated_at', 'task_started_at', 'production_protocol'],
            $model instanceof Machine, $model instanceof Mould => ['status'],
            $model instanceof Product => ['color_id'],
            $model instanceof Color => ['code'],
            $model instanceof SpecialPermissionRequest => ['status', 'order_id'],
        };

        if ($model->wasRecentlyCreated || $model->wasChanged($fields)) {
            app(ColorUsageSynchronizer::class)->sync();
        }
    }

    public function deleted(Model $model): void
    {
        app(ColorUsageSynchronizer::class)->sync();
    }
}
