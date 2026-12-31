<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;

/**
 * The screens an agent left that are not shown.
 */
final class BrokenScreensData extends JournalData
{
    /**
     * @param  string  $agentActorId
     * @param  list<string>  $screens  their names
     */
    public function __construct(
        public readonly string $agentActorId,
        public readonly array $screens,
    ) {}
}
