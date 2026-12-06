<?php

declare(strict_types=1);

namespace App\Access\System;

use App\Access\Contracts\Authorizer;
use App\Access\Contracts\AuthorizerProvider;
use App\Access\Dtos\TrustedEntryAuthority;
use App\Access\Exceptions\ActorNotAllowed;
use App\Access\UnrestrictedAuthorizer;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\CurrentActor;
use App\States\Engine\Engine\EngineAccess;

/**
 * The journal itself acts as the system through several trusted entries; each entry may act only on the subjects of
 * the policies SystemEntryPolicyRegistry lists for it, and a system actor outside a listed entry may do nothing. Each
 * family of commands adds its policies to the entries that need them.
 */
final readonly class SystemAuthorizerProvider implements AuthorizerProvider
{
    public function __construct(
        private CurrentActor $actors,
        private SystemEntryPolicyRegistry $systemPolicies,
        private EngineAccess $engine,
    ) {}

    /**
     * @throws ActorNotAllowed
     */
    public function forActor(Actor $actor): Authorizer
    {
        if ($this->engine->isGranted()) {
            return new UnrestrictedAuthorizer();
        }

        $authority = $this->actors->authority();
        $entry = $authority instanceof TrustedEntryAuthority ? $authority->entry : '';

        if (! $this->systemPolicies->has($entry)) {
            throw ActorNotAllowed::outsideTrustedEntry($authority->description());
        }

        return new SystemEntryAuthorizer($this->systemPolicies->of($entry));
    }

    /**
     * @throws ActorNotAllowed
     */
    public function forTarget(Actor $target): Authorizer
    {
        throw ActorNotAllowed::withoutStoredAuthority('system');
    }
}
