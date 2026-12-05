<?php

declare(strict_types=1);

namespace App\Skills\Commands\RequestSkillRead;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Skills\Data\RequestedSkillReads;
use App\Skills\Policies\SkillPolicy;

/**
 * Asks a session's agent to read skills its start handed it whole; answers the keys it was asked to read.
 *
 * @extends Command<RequestedSkillReads>
 */
#[Authorize(SkillPolicy::class, AccessType::Read)]
final readonly class RequestSkillReadCommand extends Command
{
    /**
     * @param  list<string>  $skillKeys
     */
    public function __construct(
        public string $sessionId,
        public array $skillKeys,
    ) {}
}
