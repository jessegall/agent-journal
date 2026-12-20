<?php

declare(strict_types=1);

namespace App\Engine\Records\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when an agent names a record by its number, which only users use, in place of its id.
 */
final class RecordNamedByNumber extends DomainRefusal
{
    /**
     * Refuses the number and says where its id is found.
     */
    public static function for(string $type, string $number): self
    {
        return new self('record.named_by_number', __('core.engine.records.named_by_number', [
            'type' => $type,
            'number' => $number,
        ]));
    }
}
