<?php

declare(strict_types=1);

namespace Tests\Fixtures\AssertableJournalDomain\Lamps;

use Tests\Support\Journal\AssertableJournal;

/**
 * The journal of a domain, in its tests folder.
 */
final class LampAssertableJournal extends AssertableJournal
{
    public function assertLampRaised(): void {}
}
