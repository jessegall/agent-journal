<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use Domain\JournalLinks\Enums\TunnelReach;

/**
 * What the journal got at a public address it opened.
 */
final class TunnelReachData extends JournalData
{
    public function __construct(
        public readonly string $address,
        public readonly TunnelReach $reach,
    ) {}
}
