<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Http\Contracts\ListAudience as ListAudienceContract;
use App\Http\Dtos\ListSubject;
use App\Support\IdList;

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
