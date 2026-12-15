<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\JournalData;

/**
 * What a plan keeps of one of its tasks: whether it ended, as Tasks reported it.
 */
final class UpdatePlanTaskData extends JournalData
{
    public function __construct(public readonly bool $isEnded) {}
}
