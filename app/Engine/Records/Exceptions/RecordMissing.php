<?php

declare(strict_types=1);

namespace App\Engine\Records\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

/**
 * Says that a record somebody named does not exist.
 */
final class RecordMissing extends DomainRefusal
{
    /**
     * The refusal for an id that no record of the class has, by the short name its domain gives that class.
     *
     * @param  class-string  $class
     * @return self
     */
    public static function of(string $class): self
    {
        $name = self::name($class);
        $record = Str::of(class_basename($name))->snake(' ')->replace('_', ' ')->toString();

        return new self('record.missing', __('core.engine.records.record_missing.of', ['record' => $record]));
    }

    /**
     * The word the class of the missing record goes by.
     */
    private static function name(string $class): string
    {
        if (! is_a($class, Model::class, true)) {
            return $class;
        }

        return (string) Relation::getMorphAlias($class);
    }
}
