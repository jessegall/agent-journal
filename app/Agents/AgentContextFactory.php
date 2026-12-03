<?php

declare(strict_types=1);

namespace App\Agents;

use App\Access\Contracts\StartProfileAdmission;
use App\Agents\Exceptions\CredentialRefused;
use App\Agents\Models\AgentSession;
use App\Agents\Repositories\CredentialRepository;
use App\Profiles\StartProfilePin;
use App\Support\AgentContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Builds the context of one agent request from its start token, sent as its bearer token; ids in the body or other
 * headers count for nothing.
 */
final readonly class AgentContextFactory
{
    public function __construct(private CredentialRepository $credentials, private StartProfileAdmission $profiles) {}

    /**
     * The call's context once its token names a live session, with the admitted profile revision its start was
     * pinned to; any failure is the same refused credential.
     *
     * @throws CredentialRefused
     */
    public function admit(Request $request): AdmittedAgent
    {
        $token = $request->bearerToken() ?? throw CredentialRefused::missing();

        return $this->admitSession($this->credentials->sessionFor($token), $request->getContent());
    }

    /**
     * The context of the session acting as its agent, with the call's body and the admitted profile revision its
     * start was pinned to.
     */
    public function admitSession(AgentSession $session, string $body): AdmittedAgent
    {
        $pin = new StartProfilePin((string) $session->profile_key, (int) $session->profile_revision);
        $call = new SignedCall((string) Str::ulid(), CarbonImmutable::now(), SignedCall::digestOf($body));

        $context = AgentContext::ofSession($session, $call);
        $authority = $this->profiles->admit($pin->key, $pin->revision);

        return new AdmittedAgent(
            $context,
            $authority,
        );
    }
}
