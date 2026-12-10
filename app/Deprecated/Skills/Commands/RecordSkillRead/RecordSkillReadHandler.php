<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\RecordSkillRead;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Skills\Commands\RecordSkillRead\RecordSkillReadCommand;

/**
 * @deprecated
 */
final readonly class RecordSkillReadHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private AgentSessionResolver $session,

    ) {}

    public function handle(RecordSkillReadCommand $command): bool
    {
        $session = $this->session->byId($command->sessionId)->resolve();

        $skillKey = $command->skillKey;

        if (! $session->hasSkill($skillKey)) {
            return false;
        }

        $session->createSkillReadEntry($skillKey, $command->evidence, $command->address);

        return true;
    }
}
