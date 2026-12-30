<?php

declare(strict_types=1);

namespace Tests\Fixtures\AssertableJournalDomain\Lamps;

use RuntimeException;

/**
 * A helper of its own for raised events, as the rule must find.
 */
trait LampHelpers
{
    private function assertLampRaised(): void
    {
        throw new RuntimeException('Use the journal.');
    }
}
