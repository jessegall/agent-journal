<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Data\JournalDto;
use Domain\Plugins\Enums\ScanStage;

/**
 * The stage a running scan is on, and how much of it is done.
 */
final class ScanStep extends JournalDto
{
    public function __construct(public readonly ScanStage $stage, public readonly int $percentage) {}
}
