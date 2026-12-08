<?php

declare(strict_types=1);

namespace App\Records\Dtos\Support;

use App\Support\IdListPage;

/**
 * The page of records a caller asks for, after a cursor id.
 */
final readonly class IdPageSelection
{
    public function __construct(public IdListPage $page) {}
}
