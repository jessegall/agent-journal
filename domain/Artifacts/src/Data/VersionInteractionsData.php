<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;

/**
 * Whether a version of an artifact has anything to play.
 */
final class VersionInteractionsData extends JournalData
{
    public function __construct(public readonly bool $isInteractive) {}
}
