<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;

/**
 * The commit the journal runs, which the journal command compares with its own.
 */
final class ClientCommitData extends JournalData
{
    public function __construct(
        public readonly string $commit,
    ) {}
}
