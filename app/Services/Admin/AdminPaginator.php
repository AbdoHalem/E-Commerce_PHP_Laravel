<?php

declare(strict_types=1);

namespace App\Services\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

final class AdminPaginator
{
    private const int PER_PAGE = 10;

    public static function paginate(Builder $query): LengthAwarePaginator
    {
        $total = $query->toBase()->getCountForPagination();
        $lastPage = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($lastPage, max(1, Paginator::resolveCurrentPage()));

        return $query->paginate(self::PER_PAGE, page: $page, total: $total);
    }
}
