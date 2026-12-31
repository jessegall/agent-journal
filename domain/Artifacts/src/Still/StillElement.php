<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use App\Engine\Options\Option;

/**
 * One element of the new file.
 */
final class StillElement
{
    /**
     * @var array<string, string>
     */
    public array $attributes = [];

    /**
     * @var list<StillElement|string>
     */
    public array $children = [];

    public function __construct(public readonly string $name, public readonly bool $isSvg = false) {}

    /**
     * The value of the attribute; none when the element does not have it.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function attribute(string $name): Option
    {
        return Option::fromValue($this->attributes[$name] ?? null);
    }

    /**
     * @param  string  $name
     * @return bool
     */
    public function has(string $name): bool
    {
        return isset($this->attributes[$name]);
    }

    /**
     * Gives the attribute the value.
     */
    public function set(string $name, string $value): void
    {
        $this->attributes[$name] = $value;
    }

    /**
     * Takes the attributes off the element.
     */
    public function remove(string ...$names): void
    {
        foreach ($names as $name) {
            unset($this->attributes[$name]);
        }
    }
}
