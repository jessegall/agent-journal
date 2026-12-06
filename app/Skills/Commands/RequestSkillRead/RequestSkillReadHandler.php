<?php

declare(strict_types=1);

namespace App\Skills\Commands\RequestSkillRead;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Skills\Data\RequestedSkillReads;
use App\Skills\Exceptions\SkillReadRefused;
use App\Skills\SkillReadRequester;

final readonly class RequestSkillReadHandler implements CommandHandler
{
    public function __construct(
        private SkillReadRequester $requests,
    ) {}

    /**
     * @throws SkillReadRefused
     */
    public function handle(RequestSkillReadCommand $command): RequestedSkillReads
    {
        $session = AgentSessionResolver::oneById($command->sessionId)->resolve();

        if (! $session->isActive()) {
            throw SkillReadRefused::sessionEnded($session->id);
        }

        foreach ($command->skillKeys as $key) {
            if (! $session->hasSkill($key)) {
                throw SkillReadRefused::notHanded($key);
            }
        }

        $this->requests->request($session->target, $command->skillKeys);

        return new RequestedSkillReads($command->skillKeys);
    }
}
