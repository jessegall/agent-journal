<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Agents;

use App\Agents\AgentContext;
use App\Agents\Exceptions\CredentialRefused;
use App\Agents\Models\AgentSession;
use App\Agents\SignedCall;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Deprecated\Http\Agents\StartProfileAdmission;
use App\Deprecated\Http\Agents\AdmittedAgent;
use App\Deprecated\Http\Agents\SessionCredentialResolver;

/**
 * Builds the context of one agent request from its start token, sent as its bearer token; ids in the body or other
 * headers count for nothing.
 *
 * @deprecated
 */
final readonly class AgentContextFactory
{
    public function __construct(private StartProfileAdmission $profiles) {}

    /**
     * The call's context once its token names a live session, with the admitted profile revision its start was
     * pinned to; any failure is the same refused credential.
     *
     * @throws CredentialRefused
     */
    public function admit(Request $request): AdmittedAgent
    {
        $token = $request->bearerToken() ?? throw CredentialRefused::missing();

        $session = SessionCredentialResolver::of($token)->resolve();

        return $this->admitSession($session, $request->getContent());
    }

    /**
     * The context of the session acting as its agent, with the call's body and the admitted profile revision its
     * start was pinned to.
     */
    public function admitSession(AgentSession $session, string $body): AdmittedAgent
    {
        $call = new SignedCall((string) Str::ulid(), CarbonImmutable::now(), SignedCall::digestOf($body));

        $context = AgentContext::ofSession($session, $call);
        $authority = $this->profiles->admit($session->profile_key, $session->profile_revision);

        return new AdmittedAgent(
            $context,
            $authority,
        );
    }
}
