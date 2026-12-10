<?php

declare(strict_types=1);

namespace App\Skills\Commands\RequestSkillRead;

use App\Skills\Data\RequestedSkillRead;
use App\Skills\SkillCommand;

/**
 * Asks a session's agent to read skills its start handed it whole; answers the keys it was asked to read.
 *
 * @extends SkillCommand<RequestedSkillRead>
 *
 * @deprecated
 */
final readonly class RequestSkillReadCommand extends SkillCommand
{
    /**
     * @param  list<string>  $skillKeys
     */
    public function __construct(
        public string $sessionId,
        public array $skillKeys,
    ) {}
}
