<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Enumerable;
use SensitiveParameter;
use SensitiveParameterValue;
use stdClass;
use UnitEnum;

/**
 * Writes the values of a command or event as plain ones, with a mark in the place of each secret.
 */
final readonly class RecordedValues
{
    /**
     * The key of a value that is one of a fixed set, and of a moment.
     */
    public const string CHOICE = 'choice';

    public const string TIME = 'time';

    /**
     * What stands in the place of a secret.
     */
    public const string SECRET = '[secret]';

    /**
     * How deep objects inside values are written.
     */
    private const int DEPTH_LIMIT = 8;

    public function __construct(private ReflectorFactory $reflectors) {}

    /**
     * The public values of the object by their name, and a mark for each other one that holds a secret.
     *
     * @param  object  $object
     * @param  int  $depth
     * @return array<string, mixed>
     */
    public function of(object $object, int $depth = 0): array
    {
        $values = [];
        $secretNames = $this->secretNamesOf($object);

        foreach ($this->reflectors->make($object)->properties() as $property) {
            if ($property->isStatic() || $property->isVirtual() || ! $property->isInitializedOn($object)) {
                continue;
            }

            $name = $property->name();
            $value = $this->valueOf($property->readFrom($object), $depth + 1);

            if ($value !== null && in_array($name, $secretNames, true)) {
                $values[$name] = self::SECRET;
            } elseif ($property->isPublic()) {
                $values[$name] = $value;
            } elseif (self::holdSecret([$value])) {
                $values[$name] = self::SECRET;
            }
        }

        return $values;
    }

    /**
     * The names of the properties whose parameter of the constructor is marked as a secret, as PHP keeps that mark on the
     * parameter alone.
     *
     * @param  object  $object
     * @return list<string>
     */
    private function secretNamesOf(object $object): array
    {
        $names = [];

        foreach ($this->reflectors->make($object)->constructor() as $constructor) {
            foreach ($constructor->parameters() as $parameter) {
                if ($parameter->hasAttribute(SensitiveParameter::class)) {
                    $names[] = $parameter->name();
                }
            }
        }

        return $names;
    }

    /**
     * Whether a secret stands somewhere in the written values.
     *
     * @param  array<array-key, mixed>  $values
     * @return bool
     */
    public static function holdSecret(array $values): bool
    {
        return array_any(
            $values,
            static fn (mixed $value): bool => is_array($value) ? self::holdSecret($value) : $value === self::SECRET,
        );
    }

    /**
     * The value as JSON can hold it.
     */
    private function valueOf(mixed $value, int $depth): mixed
    {
        return match (true) {
            $value instanceof Option => $this->valueOf(Option::plainValueOf($value), $depth),
            $value instanceof UnitEnum => [self::CHOICE => $value::class.'::'.$value->name],
            $value instanceof DateTimeInterface => [self::TIME => $value->format(DATE_ATOM)],
            $value instanceof SensitiveParameterValue => self::SECRET,
            $value instanceof Enumerable => $this->itemsOf($value->all(), $depth),
            $value instanceof Closure, $value instanceof Model, is_resource($value) => get_debug_type($value),
            $value instanceof stdClass => $this->itemsOf((array) $value, $depth),
            is_array($value) => $this->itemsOf($value, $depth),
            // What lies deeper is not looked through for secrets, so it counts as one.
            is_object($value) => $depth > self::DEPTH_LIMIT ? self::SECRET : $this->of($value, $depth),
            default => $value,
        };
    }

    /**
     * Each item as JSON can hold it.
     *
     * @param  array<array-key, mixed>  $items
     * @param  int  $depth
     * @return array<array-key, mixed>
     */
    private function itemsOf(array $items, int $depth): array
    {
        return array_map(fn (mixed $item): mixed => $this->valueOf($item, $depth + 1), $items);
    }
}
