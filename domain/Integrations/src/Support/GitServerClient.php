<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\ResponseSizeLimit;
use Domain\Integrations\Dto\GitLogin;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\GitServerAnswer;
use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\RelayGitRequest;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/**
 * Has a Git server say what an account may do with a repository, by the list of branches Git reads before it fetches or
 * pushes.
 */
final readonly class GitServerClient
{
    private const int SECONDS_LIMIT = 20;

    /**
     * The most bytes of a list of branches.
     */
    private const int BYTE_LIMIT = 64 * 1024 ** 2;

    /**
     * How a server may end the name of a repository.
     */
    private const array ENDINGS = ['.git', ''];

    /**
     * How a server writes that it does not take the login.
     */
    private const array LOGIN_REFUSALS = [401, 403];

    public function __construct(private PrivateHttpClient $http) {}

    /**
     * Whether the server lets the login fetch from the repository or push to it.
     *
     * @throws PublicAddressRefused for a server that is not on the internet
     * @throws IntegrationAccountRefused when the server does not answer
     */
    public function answerFor(
        RepositoryAddress $address,
        GitService $service,
        #[SensitiveParameter] GitLogin $login,
    ): GitServerAnswer {
        $answers = [];

        foreach (self::ENDINGS as $ending) {
            $answer = $this->answerAt("https://{$address->host}/{$address->fullName()}{$ending}", $service, $login);

            if ($answer->is(GitServerAnswer::Open)) {
                return $answer;
            }

            $answers[] = $answer;
        }

        return in_array(GitServerAnswer::LoginRefused, $answers, true)
            ? GitServerAnswer::LoginRefused
            : GitServerAnswer::NotFound;
    }

    /**
     * What the server says at the one address.
     */
    private function answerAt(
        string $repository,
        GitService $service,
        #[SensitiveParameter] GitLogin $login,
    ): GitServerAnswer {
        $limit = new ResponseSizeLimit(self::BYTE_LIMIT);

        try {
            $response = $this->http->toPublicServer($repository, $limit, self::SECONDS_LIMIT)
                ->withBasicAuth($login->username, $login->password)
                ->get("{$repository}/".RelayGitRequest::DISCOVERY, ['service' => $service->value]);
        } catch (ConnectionException) {
            throw IntegrationAccountRefused::unreachable((string) parse_url($repository, PHP_URL_HOST));
        }

        return self::answerOf($response, $service);
    }

    /**
     * What the response says.
     */
    private static function answerOf(Response $response, GitService $service): GitServerAnswer
    {
        if (in_array($response->status(), self::LOGIN_REFUSALS, true)) {
            return GitServerAnswer::LoginRefused;
        }

        if ($response->ok() && $response->header('Content-Type') === $service->listType()) {
            return GitServerAnswer::Open;
        }

        return GitServerAnswer::NotFound;
    }
}
