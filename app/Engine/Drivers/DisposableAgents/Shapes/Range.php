<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents\Shapes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\ReflectedProperty;
use Illuminate\JsonSchema\Types\ArrayType;
use Illuminate\JsonSchema\Types\IntegerType;
use Illuminate\JsonSchema\Types\NumberType;
use Illuminate\JsonSchema\Types\StringType;
use Illuminate\JsonSchema\Types\Type;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The least and the most that a property allows of a length, a number or a count.
 */
final readonly class Range
{
    /**
     * @param  Option<int>  $least
     * @param  Option<int>  $most
     */
    public function __construct(private Option $least = new None(), private Option $most = new None()) {}

    /**
     * The range of the property's Min and Max.
     */
    public static function of(ReflectedProperty $property): self
    {
        return new self(self::limitOf($property, Min::class), self::limitOf($property, Max::class));
    }

    /**
     * The same range with a least of at least the given one.
     */
    public function from(int $least): self
    {
        $raised = max($least, $this->least->getOrElse($least));

        return new self(Option::fromValue($raised), $this->most);
    }

    /**
     * Whether the number lies within the range.
     */
    public function holds(int $number): bool
    {
        return $number >= $this->least->getOrElse($number) && $number <= $this->most->getOrElse($number);
    }

    /**
     * Sets the range on a schema that takes a minimum and a maximum.
     *
     * @template TSchema of ArrayType|IntegerType|NumberType|StringType
     *
     * @param  TSchema  $schema
     * @return TSchema
     */
    public function applyTo(ArrayType|IntegerType|NumberType|StringType $schema): Type
    {
        foreach ($this->least as $least) {
            $schema->min($least);
        }

        foreach ($this->most as $most) {
            $schema->max($most);
        }

        return $schema;
    }

    /**
     * The number the property's attribute gives; none without the attribute.
     *
     * @param  ReflectedProperty  $property
     * @param  class-string<Min|Max>  $attribute
     * @return Option<int>
     */
    private static function limitOf(ReflectedProperty $property, string $attribute): Option
    {
        $limits = $property->findAttribute($attribute);

        return $limits->map(static fn (Min|Max $limit): int => (int) $limit->parameters()[0]);
    }
}
