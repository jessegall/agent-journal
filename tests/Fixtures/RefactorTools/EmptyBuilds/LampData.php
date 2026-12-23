<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EmptyBuilds;

use App\Engine\Data\JournalData;

final class LampData extends JournalData
{
    public function __construct(public readonly string $name = 'Lamp') {}

    /**
     * A lamp without a name of its own.
     */
    public static function unnamed(): static
    {
        return static::from([]);
    }
}
