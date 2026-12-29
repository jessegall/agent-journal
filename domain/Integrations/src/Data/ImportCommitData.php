<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;

/**
 * The commit an import clones.
 */
final class ImportCommitData extends JournalData
{
    public function __construct(public readonly string $commit) {}
}
