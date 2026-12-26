<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Dto\JournalReading;

/**
 * Has an agent read how to work with the journal at the start of each session. With a teacher the overview holds no
 * instructions; without one it does.
 */
interface JournalTeacher
{
    /**
     * What has the agent read it again after the text changed.
     */
    public function readAgain(): JournalReading;
}
