<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Commands\AcknowledgeTurnRequest;

use App\Support\Command;

/**
 * Acknowledges the turn requests the host claimed for the session's runtime with the session's activity now: a hook call of the
 * session is activity after its turn request was taken. Run by the hook endpoint for the agent whose hook it answers.
 *
 * @extends Command<null>
 */
final readonly class AcknowledgeTurnRequestCommand extends Command
{
    public function __construct(public string $sessionId) {}
}
