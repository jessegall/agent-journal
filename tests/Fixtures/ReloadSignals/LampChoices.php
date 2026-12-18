<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReloadSignals;

/**
 * A source of choices that names its reload signals in a fixed list of a method of the object.
 */
final class LampChoices
{
    /**
     * The event groups that change the choices.
     */
    public function invalidatedBy(): array
    {
        return [
            LampEvent::class,
        ];
    }
}
