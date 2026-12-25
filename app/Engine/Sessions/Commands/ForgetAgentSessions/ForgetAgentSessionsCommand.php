<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\ForgetAgentSessions;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Forgets the sessions of an agent on every driver, as what they were about is over and their files are gone.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class ForgetAgentSessionsCommand extends Command
{
    public function __construct(public string $actorId) {}
}
