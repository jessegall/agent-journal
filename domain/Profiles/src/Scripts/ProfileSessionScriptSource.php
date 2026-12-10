<?php

declare(strict_types=1);

namespace Domain\Profiles\Scripts;

use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use Domain\Profiles\Contracts\ProfileScriptReader;
use Domain\Scripts\Contracts\SessionScriptReader;
use Domain\Scripts\Data\CompiledScript;

/**
 * The compiled script frozen by a session's selected profile revision.
 *
 * @deprecated
 */
final readonly class ProfileSessionScriptSource implements SessionScriptReader
{
    public function __construct(private ProfileScriptReader $scripts) {}

    public function compiledFor(string $sessionId): CompiledScript
    {
        $frozen = AgentSessionResolver::one($sessionId)->resolve()->frozen_policy;

        if ($frozen->isEmpty()) {
            return CompiledScript::none();
        }

        $policy = $frozen->get();

        if ($policy->hasNoFrozenRevision()) {
            return CompiledScript::none();
        }

        return $this->scripts->scriptAt($policy->profileKey, $policy->startRevision)->compiled;
    }
}
