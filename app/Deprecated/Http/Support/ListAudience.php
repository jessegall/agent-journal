<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Support;

use App\Deprecated\Http\Contracts\ListAudience as ListAudienceContract;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Support\IdList;

/**
 * Every user of a fact may read a list.
 *
 * @deprecated
 */
final readonly class ListAudience implements ListAudienceContract
{
    public function admittedTo(ListSubject $subject, array|string ...$userIds): array
    {
        return IdList::flatten($userIds);
    }
}
