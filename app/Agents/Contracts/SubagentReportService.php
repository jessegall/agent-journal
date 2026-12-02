<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Agents\Exceptions\SubagentMessageRefused;

/**
 * What other areas may ask of the delegated work's messages: why nobody writes into an inbox any more, the same
 * refusal a send into it meets.
 */
interface SubagentReportService
{
    /**
     * The refusal a send into this inbox meets because a child of it ended its delegated work; null when it meets none.
     */
    public function sendRefusalIn(string $inboxId): SubagentMessageRefused|null;
}
