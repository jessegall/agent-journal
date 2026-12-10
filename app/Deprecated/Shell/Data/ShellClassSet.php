<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use App\Deprecated\Shell\Enums\ShellClass;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A set of command classes, each held once and in the order of the enum; membership is exact, so edit never stands in
 * for write.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ShellClassSet extends Data
{
    /**
     * @param  list<ShellClass>  $classes
     */
    public function __construct(public readonly array $classes) {}

    public static function of(ShellClass ...$classes): self
    {
        $selected = array_filter(ShellClass::cases(), fn (ShellClass $class) => in_array($class, $classes, true));

        return new self(array_values($selected));
    }

    /**
     * @return list<string>
     */
    public function values(): array
    {
        return array_map(fn (ShellClass $class) => $class->value, $this->classes);
    }

    /**
     * @param  list<string>  $names
     */
    public static function ofValues(array $names): self
    {
        return self::of(...array_map(ShellClass::from(...), $names));
    }

    public static function none(): self
    {
        return new self([]);
    }

    public function withClass(ShellClass $class): self
    {
        return self::of($class, ...$this->classes);
    }

    public function union(self $other): self
    {
        return self::of(...$this->classes, ...$other->classes);
    }

    public function contains(ShellClass $class): bool
    {
        return in_array($class, $this->classes, true);
    }

    public function isEmpty(): bool
    {
        return $this->classes === [];
    }

    /**
     * The classes of this set that the other set does not hold.
     */
    public function missingFrom(self $other): self
    {
        return self::of(...collect($this->classes)->reject(fn (ShellClass $class) => $other->contains($class))->all());
    }

    public function isWithin(self $other): bool
    {
        return $this->missingFrom($other)->isEmpty();
    }

    public function sharesAnyWith(self $other): bool
    {
        return array_any($this->classes, fn (ShellClass $class) => $other->contains($class));
    }
}
