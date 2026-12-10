<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Dtos\Support;

/**
 * The sessions of these accounts a list shows: the running ones, and at most this many recent ones of each.
 *
 * @deprecated
 */
final readonly class AccountSessionSelection
{
    /**
     * @param  list<string>  $ids
     */
    public function __construct(
        public array $ids,
        public int $limit,
    ) {}
}
