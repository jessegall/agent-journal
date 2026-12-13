<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;

/**
 * The fingerprint of what its owner saw would be lost with the project; empty when nobody looked, as for an agent.
 */
final class DeleteProjectData extends JournalData
{
    public function __construct(
        public readonly string $agreedDigest = '',
    ) {}
}
