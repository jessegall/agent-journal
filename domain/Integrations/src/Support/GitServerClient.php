<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\PausedTransfer;
use App\Engine\Http\ResponseSizeLimit;
use Domain\Integrations\Dto\GitLogin;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\GitServerReply;
use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\RelayGitRequest;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;
use Symfony\Component\HttpFoundation;

/**
 * Has a Git server say what an account may do with a repository, by the list of branches Git reads before it fetches or
 * pushes.
 */
final readonly class GitServerClient
{
    /**
     * How long a server gets, as a user waits for it.
     */
    private const int SECONDS_LIMIT = 5;

    /**
     * The most bytes that are read; nothing of the body is used.
     */
    private const int BYTE_LIMIT = 1024 ** 2;

    /**
     * How a server writes that it does not take the login.
     */
    private const array LOGIN_REFUSALS = [401, 403];

    public function __construct(private PrivateHttpClient $http) {}

    /**
     * Whether the server lets the login fetch from the repository or push to it.
     *
     * @param  RepositoryAddress  $address
     * @param  GitService  $service
     * @param  GitLogin  $login
     * @return GitServerReply
     *
     * @throws PublicAddressRefused for a server that is not on the internet
     * @throws IntegrationAccountRefused when the server does not reply in time
     */
    public function replyFor(
        RepositoryAddress $address,
        GitService $service,
        #[SensitiveParameter] GitLogin $login,
    ): GitServerReply {
        $repository = "https://{$address->host}/{$address->fullName()}";
        $isLoginRefused = false;

        // Some servers end the name of a repository in .git, and others refuse that.
        foreach (["{$repository}.git", $repository] as $written) {
            $reply = $this->replyAt($written, $service, $login);

            if ($reply->is(GitServerReply::Open)) {
                return $reply;
            }

            $isLoginRefused = $isLoginRefused || $reply->is(GitServerReply::LoginRefused);
        }

        if ($isLoginRefused) {
            return GitServerReply::LoginRefused;
        }

        return GitServerReply::NotFound;
    }

    /**
     * What the server says at the one address, by the headers of its response: the body is never read, so it cannot be
     * made larger than it looks.
     */
    private function replyAt(
        string $repository,
        GitService $service,
        #[SensitiveParameter] GitLogin $login,
    ): GitServerReply {
        try {
            $client = $this->http
                ->toPublicServer($repository, new ResponseSizeLimit(self::BYTE_LIMIT), self::SECONDS_LIMIT)
                ->withHeaders(['Accept-Encoding' => 'identity'])
                ->withOptions(['decode_content' => false])
                ->withBasicAuth($login->username, $login->password);

            $transfer = PausedTransfer::start(
                $client,
                static fn (PendingRequest $waiting): Response => $waiting->get(
                    "{$repository}/".RelayGitRequest::DISCOVERY,
                    ['service' => $service->value],
                ),
                self::BYTE_LIMIT,
            );
        } catch (ConnectionException) {
            throw IntegrationAccountRefused::unreachable((string) parse_url($repository, PHP_URL_HOST));
        }

        if (in_array($transfer->status(), self::LOGIN_REFUSALS, true)) {
            return GitServerReply::LoginRefused;
        }

        $isList = $transfer->contentType() === $service->listType();

        if ($transfer->status() === HttpFoundation\Response::HTTP_OK && $isList) {
            return GitServerReply::Open;
        }

        return GitServerReply::NotFound;
    }
}
