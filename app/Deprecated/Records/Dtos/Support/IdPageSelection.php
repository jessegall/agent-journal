<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos\Support;

use App\Deprecated\Support\IdListPage;

/**
 * One page of records after a cursor id, oldest first.
 *
 * @deprecated
 */
final readonly class IdPageSelection
{
    public function __construct(public IdListPage $page) {}
}
