<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools;

/**
 * A class whose last nullable parameter has no default, and whose calls pass the nulls it then defaults.
 */
final class Lamp
{
    public function light(string $room, string|null $colour): string
    {
        return $room.($colour ?? '');
    }

    public function evening(): string
    {
        return $this->light('hall', null).$this->light(room: 'den', colour: null);
    }

    /**
     * @param  list<string|null>  $values
     */
    public function spread(array $values): string
    {
        return $this->light('attic', ...$values);
    }
}
