<?php

declare(strict_types=1);

namespace App\Filters\Order;

use App\Enums\OrderStatus;
use Closure;
use Illuminate\Database\Eloquent\Builder;

class StatusFilter
{
    public function handle(Builder $query, Closure $next)
    {
        if (request()->has('status') && filled(request('status'))) {
            $status = OrderStatus::tryFrom(request('status'));

            if ($status) {
                $query->where('status', $status);
            }
        }

        return $next($query);
    }
}
