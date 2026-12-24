<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\Exceptions\StreamLimitExceeded;
use App\Engine\Http\ResponseSizeLimit;
use App\Engine\Options\Option;
use Domain\Integrations\Http\Requests\RelayGithubApiRequest;
use Domain\Integrations\Support\BoundedStream;
use Domain\Integrations\Support\GithubResponseStream;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;
use Symfony\Component\HttpFoundation;

/**
 * Sends a request of the GitHub command line on to GitHub with the login of a connected account, and gives back GitHub's
 * response without anything of the login.
 */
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

        // A repository that was renamed is read at its new address in the API, which needs the login again.
        if (parse_url($address, PHP_URL_HOST) === RelayGithubApiRequest::API_HOST) {
            return $client->get($address);
        }

        return $this->http
            ->toPublicUrl($address, new ResponseSizeLimit(self::FILE_LIMIT), GithubResponseStream::SECONDS_LIMIT)
            ->get('');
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

        $options = [
            'decode_content' => false,
            'stream' => $request->isReading(),
        ];

        return $this->http->request()
            ->withHeaders($headers)
            ->withToken($token)
            ->timeout(GithubResponseStream::SECONDS_LIMIT)
            ->withOptions($options);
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
            $body = $request->graphqlBody();

            return $client->withHeader('Content-Length', (string) strlen($body))
                ->withBody($body)
                ->post($request->address());
        }

        $body = new BoundedStream(Utils::streamFor($request->getContent(true)), self::UPLOAD_LIMIT);

        return $client->withBody($body, (string) $request->header('Content-Type'))
            ->send($request->method(), $request->address());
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
}
