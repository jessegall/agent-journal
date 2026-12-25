<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\BoundedStream;
use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\Exceptions\StreamLimitExceeded;
use App\Engine\Http\ResponseSizeLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Dto\GitLogin;
use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Http\Requests\RelayGitRequest;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;
use Symfony\Component\HttpFoundation;

/**
 * Sends a request of Git in an agent's container on to the server of the repository with the login of a connected account,
 * and gives back the answer without anything of the login.
 */
final readonly class GitHttpRelay
{
    /**
     * What stands for the account of a request that is sent without a login.
     */
    public const string ANYONE = 'anyone';

    /**
     * The most bytes Git may send in one request, as the front door and PHP allow too.
     */
    private const int UPLOAD_LIMIT = 1024 ** 3;

    public function __construct(
        private PrivateHttpClient $http,
        private GithubResponseStream $stream,
    ) {}

    /**
     * The answer of the repository's server to the request of Git, with the login, or as anyone without one.
     *
     * @param  RelayGitRequest  $request
     * @param  GitService  $service
     * @param  Option<GitLogin>  $login
     * @return HttpFoundation\Response
     */
    public function relay(
        RelayGitRequest $request,
        GitService $service,
        #[SensitiveParameter] Option $login = new None(),
    ): HttpFoundation\Response {
        if ((int) $request->header('Content-Length') > self::UPLOAD_LIMIT) {
            return self::tooLarge();
        }

        try {
            $client = $this->clientFor($request, $service, $login);
            $response = $this->stream->withinLimit(fn (): Response => $this->send($client, $request, $service));
        } catch (ConnectionException) {
            return new HttpFoundation\Response(status: HttpFoundation\Response::HTTP_BAD_GATEWAY);
        } catch (StreamLimitExceeded) {
            return self::tooLarge();
        } catch (PublicAddressRefused $refused) {
            report($refused);

            return new HttpFoundation\Response(status: HttpFoundation\Response::HTTP_NOT_FOUND);
        }

        if ($request->isDiscovery() && ! self::isListOf($response, $request, $service)) {
            return new HttpFoundation\Response(status: HttpFoundation\Response::HTTP_NOT_FOUND);
        }

        return $this->passedOn($response);
    }

    /**
     * What Git gets back: the response of the server, or only the status of its refusal.
     */
    private function passedOn(Response $response): HttpFoundation\Response
    {
        if ($response->successful()) {
            return $this->stream->passOn($response);
        }

        return new HttpFoundation\Response(status: self::refusalStatusOf($response));
    }

    /**
     * A request to the server with Git's own headers and the login. What a fetch of GitHub gives back is read as it
     * arrives, and that of another server once it is there whole, as it is tied to the address that was checked. A push
     * sends its bytes as they are read.
     *
     * @param  RelayGitRequest  $request
     * @param  GitService  $service
     * @param  Option<GitLogin>  $login
     * @return PendingRequest
     */
    private function clientFor(
        RelayGitRequest $request,
        GitService $service,
        #[SensitiveParameter] Option $login = new None(),
    ): PendingRequest {
        $headers = [
            ...$request->passedHeaders(),
            'Accept-Encoding' => 'identity',
            'User-Agent' => 'git/journal',
        ];

        $options = [
            'decode_content' => false,
            'stream' => $service->is(GitService::UploadPack),
        ];

        $client = $this->requestTo($request)
            ->withHeaders($headers)
            ->timeout(GithubResponseStream::SECONDS_LIMIT)
            ->withOptions($options);

        foreach ($login as $given) {
            return $client->withBasicAuth($given->username, $given->password);
        }

        return $client;
    }

    /**
     * A request to the server of the repository, which follows no redirect. One to a server a user named is tied to the
     * public address it was checked at.
     *
     * @throws PublicAddressRefused
     */
    private function requestTo(RelayGitRequest $request): PendingRequest
    {
        if ($request->address()->isAtGithub()) {
            return $this->http->request();
        }

        $limit = new ResponseSizeLimit(GithubResponseStream::RESPONSE_LIMIT);

        return $this->http->toPublicServer($request->remote(), $limit, GithubResponseStream::SECONDS_LIMIT);
    }

    /**
     * Whether a server that was reached for its list of branches gave one, and no page of a website. GitHub gives no such
     * page, and a refusal passes as what it is.
     */
    private static function isListOf(Response $response, RelayGitRequest $request, GitService $service): bool
    {
        return ! $response->successful()
            || $request->address()->isAtGithub()
            || $response->header('Content-Type') === $service->listType();
    }

    /**
     * Sends the list request or the pack to the repository.
     */
    private function send(PendingRequest $client, RelayGitRequest $request, GitService $service): Response
    {
        $repository = $request->remote();

        if ($request->isDiscovery()) {
            return self::discover($client, $repository, $service);
        }

        return self::exchange($client, "{$repository}/{$service->value}", $request);
    }

    /**
     * Reads the list of branches.
     */
    private static function discover(PendingRequest $client, string $repository, GitService $service): Response
    {
        return $client->get("{$repository}/".RelayGitRequest::DISCOVERY, ['service' => $service->value]);
    }

    /**
     * Sends what Git fetches or pushes.
     */
    private static function exchange(PendingRequest $client, string $address, RelayGitRequest $request): Response
    {
        $body = new BoundedStream(Utils::streamFor($request->getContent(true)), self::UPLOAD_LIMIT);

        $contentType = (string) $request->header('Content-Type');

        return $client->withBody($body, $contentType)->post($address);
    }

    /**
     * The status Git gets when the server refuses: a request for a login or for another address becomes a repository
     * not found, so Git requests no password and follows nothing.
     */
    private static function refusalStatusOf(Response $response): int
    {
        $isHidden = $response->unauthorized() || $response->redirect();

        if ($isHidden) {
            return HttpFoundation\Response::HTTP_NOT_FOUND;
        }

        return $response->status();
    }

    /**
     * What Git gets for a request with more bytes than it may send.
     */
    private static function tooLarge(): HttpFoundation\Response
    {
        return new HttpFoundation\Response(status: HttpFoundation\Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
    }
}
