<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\BoundedStream;
use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\Exceptions\StreamLimitExceeded;
use App\Engine\Http\PausedTransfer;
use App\Engine\Http\ResponseSizeLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Dto\GitLogin;
use Domain\Integrations\Dto\TransferPlace;
use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Http\Requests\RelayGitRequest;
use GuzzleHttp\Psr7\Stream;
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
        private TransferPlaceKeeper $places,
    ) {}

    /**
     * The response of the repository's server to the request of Git, with the login, or as anyone without one. Git is sent
     * back while its agent, or all of them together, have as many transfers as they may.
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

        foreach ($this->places->placeFor($request->caller()->actorId) as $place) {
            return $place->during(
                fn (): HttpFoundation\Response => $this->relayIn($place, $request, $service, $login),
            );
        }

        return self::busy();
    }

    /**
     * The response while the transfer holds the place.
     *
     * @param  TransferPlace  $place
     * @param  RelayGitRequest  $request
     * @param  GitService  $service
     * @param  Option<GitLogin>  $login
     * @return HttpFoundation\Response
     */
    private function relayIn(
        TransferPlace $place,
        RelayGitRequest $request,
        GitService $service,
        #[SensitiveParameter] Option $login = new None(),
    ): HttpFoundation\Response {
        try {
            $client = $this->clientFor($request, $service, $login)->withOptions([
                'progress' => static fn () => $place->keep(),
            ]);
            $send = fn (PendingRequest $client): Response => $this->send($client, $request, $service);

            if ($request->address()->isAtGithub()) {
                $response = $this->stream->withinLimit(static fn (): Response => $send($client));

                return $this->passedOn($response, $place);
            }

            $transfer = $this->stream->withinLimit(static fn (): PausedTransfer => PausedTransfer::start(
                $client,
                $send,
                GithubResponseStream::RESPONSE_LIMIT,
            ));
        } catch (ConnectionException) {
            return new HttpFoundation\Response(status: HttpFoundation\Response::HTTP_BAD_GATEWAY);
        } catch (StreamLimitExceeded) {
            return self::tooLarge();
        } catch (PublicAddressRefused $refused) {
            report($refused);

            return new HttpFoundation\Response(status: HttpFoundation\Response::HTTP_NOT_FOUND);
        }

        $isList = ! $request->isDiscovery() || $transfer->contentType() === $service->listType();

        if ($transfer->status() === HttpFoundation\Response::HTTP_OK && $isList) {
            return $this->stream->passOnTransfer($transfer, $place);
        }

        return new HttpFoundation\Response(status: self::refusalStatusOf($transfer->status()));
    }

    /**
     * What Git gets back of GitHub: its response, or only the status of its refusal.
     */
    private function passedOn(Response $response, TransferPlace $place): HttpFoundation\Response
    {
        if ($response->successful()) {
            return $this->stream->passOn($response, place: new Some($place));
        }

        return new HttpFoundation\Response(status: self::refusalStatusOf($response->status()));
    }

    /**
     * A request to the server with Git's own headers and the login. What a fetch gives back is read as it
     * arrives; a push sends its bytes as they are read.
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
     * Sends what Git fetches or pushes. Its bytes go on as they are read, and stop at the limit.
     */
    private static function exchange(PendingRequest $client, string $address, RelayGitRequest $request): Response
    {
        $body = new BoundedStream(new Stream($request->getContent(true)), self::UPLOAD_LIMIT);

        $contentType = (string) $request->header('Content-Type');

        return $client->withBody($body, $contentType)->post($address);
    }

    /**
     * The status Git gets when the server refuses: a request for a login, one for another address and a page of a website
     * become a repository not found, so Git requests no password and follows nothing.
     */
    private static function refusalStatusOf(int $status): int
    {
        if ($status < HttpFoundation\Response::HTTP_BAD_REQUEST || $status === HttpFoundation\Response::HTTP_UNAUTHORIZED) {
            return HttpFoundation\Response::HTTP_NOT_FOUND;
        }

        return $status;
    }

    /**
     * What Git gets, and prints, while there is no place for its transfer.
     */
    private static function busy(): HttpFoundation\Response
    {
        $line = __('integrations.prompts.git_relay.busy');

        return new HttpFoundation\Response("{$line}\n", HttpFoundation\Response::HTTP_SERVICE_UNAVAILABLE, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * What Git gets for a request with more bytes than it may send.
     */
    private static function tooLarge(): HttpFoundation\Response
    {
        return new HttpFoundation\Response(status: HttpFoundation\Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
    }
}
