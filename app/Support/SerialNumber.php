<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * S.No. for admin tables that list the newest record first: the newest row has the highest
 * number and the oldest is 1, so a record keeps its number when new ones are added.
 */
class SerialNumber
{
    public static function for(LengthAwarePaginator $page, int $index): int
    {
        return $page->total() - (($page->firstItem() ?? 1) - 1) - $index;
    }
}
