<?php

declare(strict_types=1);

namespace App\Engine\Records\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a record is called by a number that names none.
 */
final class RecordNumberUnknown extends DomainRefusal
{
    /**
     * Refuses a number no record of the type has.
     */
    public static function for(string $type, int $number): self
    {
        return new self('record.number_unknown', __('core.engine.records.number_unknown.for', [
            'type' => $type,
            'number' => $number,
        ]));
    }

    /**
     * Refuses a number for a type whose records have none.
     */
    public static function withoutNumbers(string $type): self
    {
        return new self('record.without_numbers', __('core.engine.records.number_unknown.without_numbers', [
            'type' => $type,
        ]));
    }
}
