<?php

declare(strict_types=1);

namespace App\Engine\Records\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Says that an id names a record of another type than the one asked for.
 */
final class RecordOfAnotherType extends DomainRefusal
{
    /**
     * Refuses the id and names the form the wanted record is written in.
     */
    public static function for(string $wanted, string $given): self
    {
        return new self('record.of_another_type', __('core.engine.records.of_another_type', [
            'wanted' => $wanted,
            'given' => $given,
        ]));
    }
}
