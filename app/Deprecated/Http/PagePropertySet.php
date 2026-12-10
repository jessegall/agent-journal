<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Deprecated\Http\Exceptions\DuplicatePageProperty;

/**
 * The props of one page gathered from each producer once: a name a second producer chooses again fails at once,
 * naming both producers.
 *
 * @deprecated
 */
final class PagePropertySet
{
    /**
     * @var array<string, string>
     */
    private array $owners = [];

    /**
     * @var array<string, mixed>
     */
    private array $values = [];

    /**
     * Claims the names for the producer before anything is added, such as the page's declared props.
     *
     * @param  list<string>  $names
     */
    public function reserve(string $owner, array $names): void
    {
        foreach ($names as $name) {
            if (array_key_exists($name, $this->owners)) {
                throw DuplicatePageProperty::between($name, $this->owners[$name], $owner);
            }

            $this->owners[$name] = $owner;
        }
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function add(string $owner, array $values): void
    {
        $this->reserve($owner, array_keys($values));
        $this->values += $values;
    }

    /**
     * @return array<string, mixed>
     */
    public function values(): array
    {
        return $this->values;
    }
}
