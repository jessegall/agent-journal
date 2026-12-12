<?php

declare(strict_types=1);

namespace App\Engine\Data;

use App\Engine\Data\Exceptions\BuildIncomplete;
use Spatie\LaravelData\Contracts\BaseData;

/**
 * The values a generated builder collects, and the value class it builds from them with ::from().
 */
abstract class ValueBuilding
{
    /**
     * @var array<string, mixed>
     */
    private array $values = [];

    /**
     * The builder with the value set under its property's name.
     */
    protected function with(string $name, mixed $value): static
    {
        $this->values[$name] = $value;

        return $this;
    }

    /**
     * The value class built from the values; refused while a required one is missing.
     *
     * @template T of BaseData
     *
     * @param  class-string<T>  $class
     * @param  list<string>  $required
     * @return T
     *
     * @throws BuildIncomplete
     */
    protected function built(string $class, array $required): BaseData
    {
        $missing = array_values(array_diff($required, array_keys($this->values)));

        if ($missing !== []) {
            throw BuildIncomplete::missing($class, $missing);
        }

        return $class::from($this->values);
    }
}
