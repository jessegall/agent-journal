<?php

declare(strict_types=1);

namespace App\Engine\Data\Validation;

use App\Engine\Options\Option;
use DateTimeInterface;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\DataConfig;
use WeakMap;

/**
 * Checks a Data that is made already by the rules of its class, each object once. A clone is another object.
 */
final readonly class DataValidator
{
    /**
     * The objects that passed, each forgotten when PHP deletes it.
     *
     * @var WeakMap<Data|Dto, bool>
     */
    private WeakMap $passed;

    public function __construct(private DataConfig $config)
    {
        $this->passed = new WeakMap();
    }

    /**
     * Refuses the Data when a value of it breaks a rule of its property.
     *
     * @param  Data|Dto  $data
     *
     * @throws ValidationException
     */
    public function validate(Data|Dto $data): void
    {
        if ($this->passed->offsetExists($data)) {
            return;
        }

        $data::validate($this->valuesOf($data));

        $this->passed->offsetSet($data, true);
    }

    /**
     * Refuses the values a Data is made from when one breaks a rule of its property.
     *
     * @param  class-string<Data>  $class
     * @param  array<string, mixed>  $values
     *
     * @throws ValidationException
     */
    public function validateValues(string $class, array $values): void
    {
        $given = array_filter($values, self::isGiven(...));

        $class::validate(array_map($this->plainValueOf(...), $given));
    }

    /**
     * The Data made from values sent from outside, checked against its rules once: the bus does not check it again.
     *
     * @template TData of Data
     *
     * @param  class-string<TData>  $class
     * @param  array<string, mixed>  $values
     * @return TData
     *
     * @throws ValidationException
     */
    public function create(string $class, array $values): Data
    {
        $data = $class::validateAndCreate($values);

        $this->passed->offsetSet($data, true);

        return $data;
    }

    /**
     * The values the Data was given, by the names its rules read them by.
     *
     * @param  Data|Dto  $data
     * @return array<string, mixed>
     */
    private function valuesOf(Data|Dto $data): array
    {
        $values = [];

        foreach ($this->config->getDataClass($data::class)->properties as $property) {
            $value = $data->{$property->name};

            if (self::isGiven($value)) {
                $values[$property->inputMappedName ?? $property->name] = $this->plainValueOf($value);
            }
        }

        return $values;
    }

    /**
     * Whether the value was given: an Optional was left out, and null and an empty Option hold nothing to check.
     */
    private static function isGiven(mixed $value): bool
    {
        return match (true) {
            $value === null, $value instanceof Optional => false,
            $value instanceof Option => $value->isDefined(),
            default => true,
        };
    }

    /**
     * The value with every Data in it as its values and a time as the text it is sent as; any other value as it is.
     */
    private function plainValueOf(mixed $value): mixed
    {
        return match (true) {
            $value instanceof Data, $value instanceof Dto => $this->valuesOf($value),
            $value instanceof Option => $this->plainValueOf($value->get()),
            $value instanceof DateTimeInterface => $value->format(DATE_ATOM),
            $value instanceof DataCollection => array_map($this->plainValueOf(...), $value->items()),
            is_array($value) => array_map($this->plainValueOf(...), $value),
            default => $value,
        };
    }
}
