<?php

declare(strict_types=1);

namespace Domain\Profiles\Scripts;

use App\Resolvers\Agents\AgentSessionResolver;
use Domain\Profiles\Contracts\ProfileScripts;
use Domain\Scripts\Contracts\SessionScripts;
use Domain\Scripts\Data\CompiledScript;

/** Reads the compiled script frozen by a session's selected profile revision. */
final readonly class ProfileSessionScripts implements SessionScripts
{
    public function __construct(private ProfileScripts $scripts) {}

    public function compiledFor(string $sessionId): CompiledScript
    {
        $frozen = AgentSessionResolver::one($sessionId)->resolve()->frozen_policy;

        if ($frozen->isEmpty()) {
            return CompiledScript::none();
        }

        $policy = $frozen->get();

        if ($policy->profileKey === null || $policy->profileRevision === null) {
            return CompiledScript::none();
        }

        return $this->scripts->scriptAt($policy->profileKey, $policy->profileRevision)->compiled;
    }
}
