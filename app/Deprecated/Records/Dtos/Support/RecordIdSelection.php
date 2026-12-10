<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos\Support;

/**
 * The records a caller asks for, by their ids.
 *
 * @deprecated
 */
final readonly class RecordIdSelection
{
    /**
     * @param  list<string>  $ids
     */
    public function __construct(public array $ids) {}
}
