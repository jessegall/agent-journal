<?php

declare(strict_types=1);

namespace Tests\Fixtures\AssertableJournalDomain\Base;

use Domain\Lamps\Models\Lamp;

/**
 * A base that knows a domain, as the rule must find.
 */
class AssertableJournal
{
    public function assertRaised(): void {}

    public function lit(Lamp $item): void
    {
        $this->assertRaised();
    }

    public function assertLampIsLit(): void {}
}
