<?php

declare(strict_types=1);

namespace App\Skills\Commands\RecordSkillRead;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Skills\Models\SkillReadEntry;

final readonly class RecordSkillReadHandler implements CommandHandler
{
    public function handle(RecordSkillReadCommand $command): bool
    {
        $session = AgentSessionResolver::oneById($command->sessionId)->resolve();

        if (! $session->hasSkill($command->skillKey)) {
            return false;
        }

        SkillReadEntry::create($session, $command->skillKey, $command->evidence, $command->address);

        return true;
    }
}
