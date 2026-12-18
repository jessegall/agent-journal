<?php

declare(strict_types=1);

namespace App\Engine\Data\Validation;

use App\Engine\Options\Option;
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
            $isLeftOut = $value instanceof Optional || ($value instanceof Option && $value->isEmpty());

            if (! $isLeftOut) {
                $values[$property->inputMappedName ?? $property->name] = $this->plainValueOf($value);
            }
        }

        return $values;
    }

    /**
     * The value with every Data in it as its values; any other value as it is.
     */
    private function plainValueOf(mixed $value): mixed
    {
        return match (true) {
            $value instanceof Data, $value instanceof Dto => $this->valuesOf($value),
            $value instanceof Option => $this->plainValueOf($value->get()),
            $value instanceof DataCollection => array_map($this->plainValueOf(...), $value->items()),
            is_array($value) => array_map($this->plainValueOf(...), $value),
            default => $value,
        };
    }
}
