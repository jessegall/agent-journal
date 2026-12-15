<?php

declare(strict_types=1);

namespace App\Http\Live;

/**
 * The event groups that changed since the last broadcast, each once.
 */
final class LiveGroupCollector
{
    /**
     * @var array<string, true>
     */
    private array $groups = [];

    /**
     * Adds the groups that changed.
     *
     * @param  list<string>  $names
     */
    public function add(array $names): void
    {
        foreach ($names as $name) {
            $this->groups[$name] = true;
        }
    }

    /**
     * Every group added so far, leaving none behind.
     *
     * @return list<string>
     */
    public function pullAll(): array
    {
        $names = array_keys($this->groups);

        $this->groups = [];

        return $names;
    }
}
