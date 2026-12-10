<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos\Support;

/**
 * The numbered record a caller asks for, by its number.
 *
 * @deprecated
 */
final readonly class RecordNumberSelection
{
    public function __construct(public int $number) {}
}
