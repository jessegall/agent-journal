<?php

declare(strict_types=1);

namespace App\Skills\Commands\RequestSkillRead;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Skills\Data\RequestedSkillRead;
use App\Skills\Exceptions\SkillReadRefused;
use App\Skills\SkillReadRequester;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(AgentSession::class, [
    new IdScope(new EntryValue('command.sessionId')),
])]

// ----------[ Class ]----------

final readonly class RequestSkillReadHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private SkillReadRequester $requests,

    ) {}

    /**
     * @throws SkillReadRefused
     */
    public function handle(RequestSkillReadCommand $command): RequestedSkillRead
    {
        $session = $this->session->resolve();

        if (! $session->isActive()) {
            throw SkillReadRefused::sessionEnded($session->id);
        }

        foreach ($command->skillKeys as $key) {
            if (! $session->hasSkill($key)) {
                throw SkillReadRefused::notHanded($key);
            }
        }

        $this->requests->request($session->target, $command->skillKeys);

        return new RequestedSkillRead($command->skillKeys);
    }
}
