<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Http\Requests\GitCredentialRequest;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationSecretReader;
use Illuminate\Http\Response;

/**
 * Gives Git in an agent's container the login of a connected GitHub account of someone the agent shares a chat with,
 * for GitHub only; the login passes through and is kept nowhere.
 */
final readonly class ShowAgentGitCredentialsController
{
    /**
     * The username.
     */
    private const string USERNAME = 'x-access-token';

    /**
     * The host.
     */
    private const string HOST = 'github.com';

    public function __construct(
        private IntegrationSecretReader $credentials,
        private IntegrationRegistry $services,
        private ActorResolver $actors,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The username and password lines Git reads; not found for another host, an agent without a chat with a connected
     * account and an account that is disconnected.
     */
    public function __invoke(GitCredentialRequest $request): Response
    {
        abort_unless($request->isForHttpsHost(self::HOST), 404);

        $agent = $this->actors->actorOf(ActAsDriverRun::runOf($request)->actor_id);
        $account = $this->connectedAccountNear($agent)->getOrCall(static fn (): never => abort(404));
        $token = $this->credentials->open($account->githubReference(), $account->secretOwner());
        $body = 'username='.self::USERNAME."\npassword={$token}\n";

        return new Response($body, 200, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * The connected GitHub account of someone who shares a chat with the agent.
     *
     * @param  Actor  $agent
     * @return Option<IntegrationAccount>
     */
    private function connectedAccountNear(Actor $agent): Option
    {
        $memberIds = $this->inboxes->findMany(InboxFilters::forActor($agent)->withMembers())
            ->flatMap(static fn (InboxContract $inbox): array => $inbox->memberActorIds())
            ->unique()
            ->values()
            ->all();

        foreach ($this->services->find(IntegrationManifestData::GITHUB) as $github) {
            return IntegrationAccount::query()->forAnyActor($memberIds)->approvedFor($github)->option();
        }

        return None::create();
    }
}
