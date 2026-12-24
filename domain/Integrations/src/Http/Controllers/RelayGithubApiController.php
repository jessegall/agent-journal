<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\RelayGithubApiRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatGithubAccountReader;
use Domain\Integrations\Support\GithubApi\GithubApiGuard;
use Domain\Integrations\Support\GithubApi\GithubApiRelay;
use Domain\Integrations\Support\IntegrationSecretReader;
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
        private CurrentActor $current,
    ) {}

    /**
     * GitHub's response, or why the request is not passed on.
     */
    public function __invoke(RelayGithubApiRequest $request): Response
    {
        foreach ($this->guard->refusalOf($request) as $refusal) {
            return self::refused($refusal);
        }

        foreach ($this->accounts->accountOf($this->current->actor()) as $account) {
            return $this->relayWith($account, $request);
        }

        return self::refused(__('integrations.prompts.github_api.no_account'));
    }

    /**
     * GitHub's response to the account; a login that GitHub or the journal no longer takes is refused by its name.
     */
    private function relayWith(IntegrationAccount $account, RelayGithubApiRequest $request): Response
    {
        try {
            $token = $this->credentials->open($account->githubReference(), $account->secretOwner());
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
