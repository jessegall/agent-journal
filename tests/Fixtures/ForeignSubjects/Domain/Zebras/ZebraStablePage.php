<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignSubjects\Domain\Zebras;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Tests\Fixtures\ForeignSubjects\Domain\Stables\StablesDomain;

/**
 * Shows where a zebra sleeps while there are stables.
 */
#[RequiresOptionalDomain(StablesDomain::class)]
final class ZebraStablePage
{
    public string $stableId = '';

    public function addressOf(string $stableId): string
    {
        return route('stables.show', $stableId);
    }
}
