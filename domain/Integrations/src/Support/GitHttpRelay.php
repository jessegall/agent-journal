<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\BoundedStream;
use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\StreamLimitExceeded;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Domain\Integrations\Enums\GitService;
use Domain\Integrations\Http\Requests\RelayGitRequest;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Psr\Http\Message\StreamInterface;
use SensitiveParameter;
use Symfony\Component\HttpFoundation;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sends a request of Git in an agent's container on to GitHub with the login of a connected account, and gives back
 * GitHub's answer without anything of the login.
 */
final readonly class GitHttpRelay
{
    /**
     * The one address a request goes to.
     */
    private const string GITHUB = 'https://github.com';

    /**
     * The username GitHub takes with a token as password.
     */
    private const string USERNAME = 'x-access-token';

    /**
     * What stands for the account of a request that is sent without a login.
     */
    public const string ANYONE = 'anyone';

    /**
     * The most seconds one fetch or push takes.
     */
    private const int SECONDS_LIMIT = 1800;

    /**
     * The most bytes of an answer that are passed on.
     */
    private const int RESPONSE_LIMIT = 4 * 1024 ** 3;

    /**
     * The most bytes Git may send in one request, as the front door and PHP allow too.
     */
    private const int UPLOAD_LIMIT = 1024 ** 3;

    /**
     * The bytes that are read and passed on at once.
     */
    private const int CHUNK_LENGTH = 65536;

    public function __construct(private PrivateHttpClient $http) {}

    /**
     * GitHub's answer to the request of Git, with the login of the token, or as anyone without one.
     *
     * @param  RelayGitRequest  $request
     * @param  GitService  $service
     * @param  Option<string>  $token
     * @return HttpFoundation\Response
     */
    public function relay(
        RelayGitRequest $request,
        GitService $service,
        #[SensitiveParameter] Option $token = new None(),
    ): HttpFoundation\Response {
        if ((int) $request->header('Content-Length') > self::UPLOAD_LIMIT) {
            return self::tooLarge();
        }

        $client = $this->clientFor($request, $service, $token);

        try {
            $response = $this->withinLimit(fn (): Response => $this->send($client, $request, $service));
        } catch (ConnectionException) {
            return new HttpFoundation\Response(status: HttpFoundation\Response::HTTP_BAD_GATEWAY);
        } catch (StreamLimitExceeded) {
            return self::tooLarge();
        }

        return $this->passedOn($response);
    }

    /**
     * What Git gets back: GitHub's response, or only the status of its refusal.
     */
    private function passedOn(Response $response): HttpFoundation\Response
    {
        if ($response->successful()) {
            return $this->streamOf($response);
        }

        return new HttpFoundation\Response(status: self::refusalStatusOf($response));
    }

    /**
     * GitHub's response, passed on while it comes in.
     */
    private function streamOf(Response $response): StreamedResponse
    {
        $body = new BoundedStream($response->toPsrResponse()->getBody(), self::RESPONSE_LIMIT);

        return new StreamedResponse(fn () => $this->passOnWithinLimit($body), $response->status(), [
            'Content-Type' => $response->header('Content-Type'),
            'Cache-Control' => 'no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * A request to GitHub with Git's own headers and the login. What a fetch gives back is read as it arrives; a push
     * sends its bytes as they are read.
     *
     * @param  RelayGitRequest  $request
     * @param  GitService  $service
     * @param  Option<string>  $token
     * @return PendingRequest
     */
    private function clientFor(
        RelayGitRequest $request,
        GitService $service,
        #[SensitiveParameter] Option $token = new None(),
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

        $client = $this->http->request()
            ->withHeaders($headers)
            ->timeout(self::SECONDS_LIMIT)
            ->withOptions($options);

        foreach ($token as $password) {
            return $client->withBasicAuth(self::USERNAME, $password);
        }

        return $client;
    }

    /**
     * Sends the list request or the pack to the repository.
     */
    private function send(PendingRequest $client, RelayGitRequest $request, GitService $service): Response
    {
        $repository = self::GITHUB.'/'.$request->repository().'.git';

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
     * The status Git gets when GitHub refuses: a request for a login or for another address becomes a repository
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

    /**
     * Passes GitHub's bytes on in the time a fetch or a push may take.
     */
    private function passOnWithinLimit(StreamInterface $body): void
    {
        $this->withinLimit(static fn () => self::passOn($body));
    }

    /**
     * Passes GitHub's bytes on as they arrive. An answer over the limit ends there, which Git takes for a broken one.
     */
    private static function passOn(StreamInterface $body): void
    {
        try {
            while (! $body->eof()) {
                echo $body->read(self::CHUNK_LENGTH);

                flush();
            }
        } catch (StreamLimitExceeded $exceeded) {
            report($exceeded);
        } finally {
            $body->close();
        }
    }

    /**
     * Does the work with the time a fetch or a push may take, and gives the worker its own limit back.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function withinLimit(Closure $work): mixed
    {
        $limit = (int) ini_get('max_execution_time');

        set_time_limit(self::SECONDS_LIMIT);

        try {
            return $work();
        } finally {
            set_time_limit($limit);
        }
    }
}
