<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Http\BoundedStream;
use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\Exceptions\StreamLimitExceeded;
use App\Engine\Http\ResponseSizeLimit;
use App\Engine\Options\Option;
use Domain\Integrations\Http\Requests\RelayGithubApiRequest;
use Domain\Integrations\Support\GithubResponseStream;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;
use Symfony\Component\HttpFoundation;

/**
 * Sends a request of the GitHub command line on to GitHub with the login of a connected account, and gives back GitHub's
 * response without anything of the login.
 */
#[Scoped]
final readonly class GithubApiRelay
{
    /**
     * The headers of GitHub that the command line reads: the next page, the rights of the login and the limits.
     */
    private const array GIVEN_HEADERS = [
        'Link',
        'Retry-After',
        'X-Accepted-OAuth-Scopes',
        'X-GitHub-Request-Id',
        'X-OAuth-Scopes',
        ...self::COUNTS,
    ];

    /**
     * The headers that count what was requested with the login.
     */
    private const array COUNTS = [
        'X-RateLimit-Limit',
        'X-RateLimit-Remaining',
        'X-RateLimit-Reset',
        'X-RateLimit-Resource',
        'X-RateLimit-Used',
    ];

    /**
     * The most bytes a container may send in one request, as the front door and PHP allow too.
     */
    private const int UPLOAD_LIMIT = 1024 ** 3;

    /**
     * The most bytes of a file GitHub keeps at another address, such as a log or a file of a release.
     */
    private const int FILE_LIMIT = 1024 ** 3;

    public function __construct(
        private PrivateHttpClient $http,
        private GithubResponseStream $stream,
    ) {}

    /**
     * GitHub's response to the request, with the login of the token. A file GitHub sends the reader elsewhere for comes
     * from there, without the login.
     */
    public function relay(
        RelayGithubApiRequest $request,
        #[SensitiveParameter] string $token,
    ): HttpFoundation\Response {
        try {
            $response = $this->stream->withinLimit(fn (): Response => $this->responseTo($request, $token));
        } catch (ConnectionException|PublicAddressRefused) {
            return new HttpFoundation\Response(status: HttpFoundation\Response::HTTP_BAD_GATEWAY);
        } catch (StreamLimitExceeded) {
            return new HttpFoundation\Response(status: HttpFoundation\Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
        }

        return $this->stream->passOn($response, self::givenHeadersOf($response));
    }

    /**
     * GitHub's whole response to a GraphQL request with this body, with the login of the token and headers of the journal.
     *
     * @param  RelayGithubApiRequest  $request
     * @param  string  $token
     * @param  string  $body
     * @return Response
     *
     * @throws ConnectionException
     */
    public function graphqlResponseTo(
        RelayGithubApiRequest $request,
        #[SensitiveParameter] string $token,
        string $body,
    ): Response {
        $client = $this->http->request()
            ->withHeaders([
                'Accept' => 'application/json',
                'Accept-Encoding' => 'identity',
                'Content-Type' => 'application/json',
                'User-Agent' => 'gh/journal',
                ...array_intersect_key($request->passedHeaders(), ['GraphQL-Features' => true]),
            ])
            ->withToken($token)
            ->timeout(GithubResponseStream::SECONDS_LIMIT)
            ->withOptions(['decode_content' => false]);

        return $this->stream->withinLimit(
            static fn (): Response => self::postGraphql($client, $request->address(), $body),
        );
    }

    /**
     * The response to a GraphQL request with this text instead of the one GitHub gave, and without the counts of the login.
     */
    public static function responseWith(Response $response, string $text): HttpFoundation\Response
    {
        return new HttpFoundation\Response($text, $response->status(), [
            ...self::givenHeadersWithoutCounts($response),
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * What GitHub gives for the request, at the address it names in the end for one that only reads.
     */
    private function responseTo(RelayGithubApiRequest $request, #[SensitiveParameter] string $token): Response
    {
        $client = $this->clientFor($request, $token);
        $response = self::send($client, $request);

        if (! $request->isReading() || ! $response->redirect()) {
            return $response;
        }

        $address = $response->header('Location');

        // The API sends the old name of a repository on to its new address, which needs the login again.
        if (parse_url($address, PHP_URL_HOST) === RelayGithubApiRequest::API_HOST) {
            return self::repositoryAtNewName($client, $address);
        }

        return $this->fileAt($address);
    }

    /**
     * What the API gives at the new address of a repository, asked with the login.
     */
    private static function repositoryAtNewName(PendingRequest $client, string $address): Response
    {
        return $client->get($address);
    }

    /**
     * The file the address holds, read without the login.
     */
    private function fileAt(string $address): Response
    {
        return $this->http
            ->toPublicUrl($address, new ResponseSizeLimit(self::FILE_LIMIT), GithubResponseStream::SECONDS_LIMIT)
            ->get($address);
    }

    /**
     * A request to GitHub with the headers of the command line and the login.
     */
    private function clientFor(RelayGithubApiRequest $request, #[SensitiveParameter] string $token): PendingRequest
    {
        $headers = [
            ...$request->passedHeaders(),
            'Accept-Encoding' => 'identity',
            'User-Agent' => 'gh/journal',
        ];

        return $this->http->request()
            ->withHeaders($headers)
            ->withToken($token)
            ->timeout(GithubResponseStream::SECONDS_LIMIT)
            ->withOptions([
                'decode_content' => false,
                'stream' => $request->isReading(),
            ]);
    }

    /**
     * Sends the request, with its body as it is read.
     */
    private static function send(PendingRequest $client, RelayGithubApiRequest $request): Response
    {
        if ($request->isReading()) {
            return $client->send($request->method(), $request->address());
        }

        if ($request->isGraphql()) {
            return self::postGraphql($client, $request->address(), $request->graphqlBody());
        }

        $body = new BoundedStream(Utils::streamFor($request->getContent(true)), self::UPLOAD_LIMIT);

        return $client->withBody($body, (string) $request->header('Content-Type'))
            ->send($request->method(), $request->address());
    }

    /**
     * Sends a GraphQL request with its body, whose length stands in the place of the one the command line gave.
     */
    private static function postGraphql(PendingRequest $client, string $address, string $body): Response
    {
        return $client->replaceHeaders(['Content-Length' => (string) strlen($body)])
            ->withBody($body)
            ->post($address);
    }

    /**
     * The headers of the response the command line gets.
     *
     * @param  Response  $response
     * @return array<string, string>
     */
    private static function givenHeadersOf(Response $response): array
    {
        $headers = [];

        foreach (self::GIVEN_HEADERS as $name) {
            foreach (Option::fromValue($response->header($name)) as $value) {
                $headers[$name] = $value;
            }
        }

        return $headers;
    }

    /**
     * Those headers without the counts of the login, as other work with it shows in those.
     *
     * @param  Response  $response
     * @return array<string, string>
     */
    private static function givenHeadersWithoutCounts(Response $response): array
    {
        return array_diff_key(self::givenHeadersOf($response), array_flip(self::COUNTS));
    }
}
