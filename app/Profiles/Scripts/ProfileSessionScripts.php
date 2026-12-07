<?php

declare(strict_types=1);

namespace App\Profiles\Scripts;

use App\Resolvers\Agents\AgentSessionResolver;
use App\Scripts\Contracts\ProfileScriptReader;
use App\Scripts\Contracts\SessionScripts;
use App\Scripts\Data\CompiledScript;

/** Reads the compiled script frozen by a session's selected profile revision. */
final readonly class ProfileSessionScripts implements SessionScripts
{
    public function __construct(private ProfileScriptReader $scripts) {}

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
