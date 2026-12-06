<?php

declare(strict_types=1);

namespace App\Skills\Commands\RecordSkillRead;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Skills\Models\SkillReadEntry;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

#[Scoped(AgentSession::class, [new IdScope(new EntryValue('command.sessionId'))])]
final readonly class RecordSkillReadHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $agentSession
     */
    public function __construct(
        #[ResolvesAs(ModelResolver::ONE)]
        private AgentSessionResolver $agentSession
    ) {}

    public function handle(RecordSkillReadCommand $command): bool
    {
        $session = $this->agentSession->resolve();

        if (! $session->hasSkill($command->skillKey)) {
            return false;
        }

        SkillReadEntry::create($session, $command->skillKey, $command->evidence, $command->address);

        return true;
    }
}
