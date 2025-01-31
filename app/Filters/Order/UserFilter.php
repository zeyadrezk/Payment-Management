<?php

declare(strict_types=1);

namespace App\Filters\Order;

use Closure;
use Illuminate\Database\Eloquent\Builder;

class UserFilter
{
    public function handle(Builder $query, Closure $next): Builder
    {
        $query->where('user_id', auth()->id());

        return $next($query);
    }
}
