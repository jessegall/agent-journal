<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Optional;

/**
 * Reads the values a Data was given: those of the properties its own class declares, without what was left out.
 */
final readonly class GivenValueReader
{
    public function __construct(private ReflectorFactory $reflectors) {}

    /**
     * The given values by the name of their property.
     *
     * @param  Data|Dto  $data
     * @return array<string, mixed>
     */
    public function valuesOf(Data|Dto $data): array
    {
        $values = [];

        foreach ($this->reflectors->make($data)->declaredProperties() as $property) {
            $isColumnValue = $property->isPublic() && ! $property->hasAttribute(ChildValue::class);

            if ($isColumnValue) {
                $values[$property->name()] = $property->readFrom($data);
            }
        }

        return array_filter($values, self::isGiven(...));
    }

    /**
     * Whether the value was not left out.
     */
    private static function isGiven(mixed $value): bool
    {
        return ! $value instanceof Optional;
    }
}
