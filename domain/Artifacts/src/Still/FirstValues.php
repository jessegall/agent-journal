<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * The first value of each property the stylesheets register, as `@property` itself is left out.
 */
final class FirstValues
{
    /**
     * @var array<string, string>
     */
    private array $values = [];

    /**
     * @param  string  $property
     * @param  string  $value
     * @return void
     */
    public function set(string $property, string $value): void
    {
        $this->values[$property] = $value;
    }

    /**
     * The rule that sets them on the root, before every other rule; none when none was registered.
     *
     * @return list<string>
     */
    public function rule(): array
    {
        if ($this->values === []) {
            return [];
        }

        $declarations = array_map(
            static fn (string $property, string $value): string => $property.':'.$value,
            array_keys($this->values),
            $this->values,
        );

        return [':root{'.implode(';', $declarations).'}'];
    }
}
