<?php

declare(strict_types=1);

namespace Domain\Profiles\Scripts;

use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Dtos\StartPolicy;
use Domain\Profiles\Contracts\ProfileScriptReader;
use Domain\Scripts\Contracts\SessionScriptReader;
use Domain\Scripts\Data\CompiledScript;

/** Reads the compiled script frozen by a session's selected profile revision. */
final readonly class ProfileSessionScriptReader implements SessionScriptReader
{
    public function __construct(private ProfileScriptReader $scripts) {}

    public function compiledFor(string $sessionId): CompiledScript
    {
        $frozen = AgentSessionResolver::one($sessionId)->resolve()->frozen_policy;

        if ($frozen->isEmpty()) {
            return CompiledScript::none();
        }

        $policy = $frozen->get();

        if ($this->hasNoFrozenRevision($policy)) {
            return CompiledScript::none();
        }

        return $this->scripts->scriptAt($policy->profileKey, $policy->profileRevision)->compiled;
    }

    private function hasNoFrozenRevision(StartPolicy $policy): bool
    {
        return $policy->profileKey === null || $policy->profileRevision === null;
    }
}
