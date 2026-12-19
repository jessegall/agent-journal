<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalData;
use App\Engine\Data\JournalDto;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Closure;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;

/**
 * Reads whether a parameter of a model's constructor or change method takes a loose value or the Data.
 */
final readonly class LooseValueReader
{
    /**
     * The types a parameter takes whole: a record, an Option and a value built from named values.
     */
    private const array WHOLE_TYPES = [
        Model::class,
        Actor::class,
        RecordReference::class,
        JournalResource::class,
        Option::class,
        JournalData::class,
        JournalDto::class,
        ApiRecord::class,
    ];

    /**
     * Whether the parameter is a loose value: no record, no list of them, no Option and no Data or Dto.
     *
     * @param  Param  $parameter
     * @param  Closure(string, class-string): bool  $isBelow  whether a type stands below another
     * @return bool
     */
    public static function isLooseValue(Param $parameter, Closure $isBelow): bool
    {
        $type = $parameter->type;

        if ($type instanceof Identifier) {
            return ! in_array($type->toLowerString(), ['array', 'iterable'], true);
        }

        if (! $type instanceof Name || $type->isSpecialClassName()) {
            return false;
        }

        return ! array_any(
            self::WHOLE_TYPES,
            static fn (string $whole): bool => self::isOfType($type, $whole, $isBelow),
        );
    }

    /**
     * Whether the parameter takes a Data or a Dto.
     *
     * @param  Param  $parameter
     * @param  Closure(string, class-string): bool  $isBelow  whether a type stands below another
     * @return bool
     */
    public static function isData(Param $parameter, Closure $isBelow): bool
    {
        $type = $parameter->type;

        if (! $type instanceof Name) {
            return false;
        }

        return self::isOfType(
            $type,
            JournalData::class,
            $isBelow,
        ) || self::isOfType($type, JournalDto::class, $isBelow);
    }

    /**
     * Whether the named type is the other type or stands below it.
     *
     * @param  Name  $type
     * @param  class-string  $other
     * @param  Closure(string, class-string): bool  $isBelow
     * @return bool
     */
    private static function isOfType(Name $type, string $other, Closure $isBelow): bool
    {
        $class = DomainDependencyReader::fullNameOf($type);

        return $class === $other || $isBelow($class, $other);
    }
}
