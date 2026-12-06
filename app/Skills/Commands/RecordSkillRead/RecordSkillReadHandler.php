<?php

declare(strict_types=1);

namespace App\Skills\Commands\RecordSkillRead;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Skills\Models\SkillReadEntry;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;

final readonly class RecordSkillReadHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Bind('sessionId')]
        private AgentSessionResolver $session,

    ) {}

    public function handle(RecordSkillReadCommand $command): bool
    {
        $session = $this->session->resolve();

        if (! $session->hasSkill($command->skillKey)) {
            return false;
        }

        SkillReadEntry::create($session, $command->skillKey, $command->evidence, $command->address);

        return true;
    }
}
