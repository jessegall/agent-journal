<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Contracts;

use App\Deprecated\Http\Dtos\ListSubject;

/**
 * Who among a fact's users may read a list: the owning query's policy answers for each of them.
 *
 * @deprecated
 */
interface ListAudience
{
    /**
     * @param  string|list<string>  ...$userIds
     * @return list<string>
     */
    public function admittedTo(ListSubject $subject, array|string ...$userIds): array;
}
