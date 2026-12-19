<?php

declare(strict_types=1);

namespace App\Engine\Records\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Illuminate\Support\Str;

/**
 * Says that a record somebody named does not exist.
 */
final class RecordMissing extends DomainRefusal
{
    /**
     * The refusal for an id that no record of the class has.
     *
     * @param  class-string  $class
     * @return self
     */
    public static function of(string $class): self
    {
        $record = Str::of(class_basename($class))->snake(' ')->toString();

        return new self('record.missing', __('core.engine.records.record_missing.of', ['record' => $record]));
    }
}
