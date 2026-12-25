<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\RelayGithubApiRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Support\ChatGithubAccountReader;
use Domain\Integrations\Support\GithubApi\GithubApiGuard;
use Domain\Integrations\Support\GithubApi\GithubApiRelay;
use Domain\Integrations\Support\GithubApi\ListedGraphqlRelay;
use Domain\Integrations\Support\GithubApi\ListedRepositoryRelay;
use Domain\Integrations\Support\IntegrationSecretReader;
use Domain\Integrations\Support\TransferPlaceKeeper;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the GitHub command line of an agent work with the account chosen in its chat. The login stays in the journal, and
 * what an agent may not do there never reaches GitHub.
 */
final readonly class RelayGithubApiController
{
    public function __construct(
        private GithubApiGuard $guard,
        private GithubApiRelay $relay,
        private ChatGithubAccountReader $accounts,
        private IntegrationSecretReader $credentials,
        private ChatAccess $access,
        private ListedRepositoryRelay $listed,
        private ListedGraphqlRelay $graphql,
        private TransferPlaceKeeper $places,
    ) {}

    /**
     * GitHub's response, or why the request is not passed on. It holds a place among the transfers of the agent, as a file
     * of a release takes as long as one of Git.
     */
    public function __invoke(RelayGithubApiRequest $request): Response
    {
        foreach ($this->places->placeFor($request->caller()->actorId) as $place) {
            return $place->during(fn (): Response => $this->responseTo($request));
        }

        return self::refused(__('integrations.prompts.git_relay.busy'));
    }

    /**
     * GitHub's response, or why the request is not passed on.
     */
    private function responseTo(RelayGithubApiRequest $request): Response
    {
        foreach ($this->guard->refusalOf($request) as $refusal) {
            return self::refused($refusal);
        }

        foreach ($this->accounts->accountOf($request->caller()) as $account) {
            return $this->relayWith($account, $request);
        }

        if ($this->accounts->isHeldBack($request->caller())) {
            return self::refused(__('integrations.prompts.github_api.held_back'));
        }

        try {
            if ($request->isGraphql()) {
                return $this->graphql->relay($request);
            }

            return $this->listed->relay($request);
        } catch (IntegrationAccountRefused $refused) {
            return self::refused($refused->getMessage());
        }
    }

    /**
     * GitHub's response to the account; a login that GitHub or the journal no longer takes is refused by its name.
     */
    private function relayWith(IntegrationAccount $account, RelayGithubApiRequest $request): Response
    {
        try {
            $permit = $this->access->permitForGithub($request->caller(), $account->id);
            $token = $this->credentials->open($permit, RelayGithubApiRequest::API_HOST);
        } catch (IntegrationAccountRefused $refused) {
            return self::refused($refused->getMessage());
        }

        $response = $this->relay->relay($request, $token);

        if ($response->getStatusCode() === Response::HTTP_UNAUTHORIZED) {
            return self::refused(__('integrations.prompts.github_api.sign_in', ['name' => $account->shortName()]));
        }

        return $response;
    }

    /**
     * The refusal in the shape of GitHub's own, whose message the command line prints.
     */
    private static function refused(string $message): JsonResponse
    {
        return new JsonResponse(['message' => $message], Response::HTTP_FORBIDDEN);
    }
}
