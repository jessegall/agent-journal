<?php

declare(strict_types=1);

namespace App\Records\Dtos\Support;

use App\Support\IdListPage;

/**
 * One page of records after a cursor id, oldest first.
 *
 * @deprecated
 */
final readonly class IdPageSelection
{
    public function __construct(public IdListPage $page) {}
}
