<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Http\BoundedStream;
use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\Exceptions\StreamLimitExceeded;
use App\Engine\Http\ResponseSizeLimit;
use App\Engine\Options\Option;
use Closure;
use Domain\Integrations\Dto\GithubJson;
use Domain\Integrations\Dto\GithubRestRequest;
use Domain\Integrations\Enums\GithubRestForm;
use Domain\Integrations\Support\GithubResponseStream;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;
use Symfony\Component\HttpFoundation;

/**
 * Sends a request to GitHub's REST API for a chat with a list of repositories, in words the journal wrote itself, and gives
 * back only what may be shown of the response.
 */
final readonly class GithubRestExchange
{
    /**
     * The headers of GitHub the command line gets: the next page, the rights of the login, and when to try again. The
     * counts of the login are left out, as other work with it shows in those.
     */
    private const array GIVEN_HEADERS = ['Link', 'Retry-After', 'X-Accepted-OAuth-Scopes', 'X-OAuth-Scopes'];

    /**
     * How GitHub names a repository in the address it sends a request on to, as after a rename.
     */
    private const string NUMBERED = '#^https://api\.github\.com/repositories/(\d+)/?([^?]*)(?:\?.*)?$#D';

    /**
     * The most bytes of a file, sent or fetched.
     */
    private const int FILE_LIMIT = 1024 ** 3;

    public function __construct(
        private PrivateHttpClient $http,
        private GithubResponseStream $stream,
        private GithubRestRegistry $registry,
    ) {}

    /**
     * The response to the request with the login of the token.
     */
    public function responseTo(
        GithubRestRequest $request,
        #[SensitiveParameter] string $token,
    ): HttpFoundation\Response {
        return $this->withinLimits(function () use ($request, $token): HttpFoundation\Response {
            $client = $this->clientFor($request, $token);
            $response = self::send($client, $request);

            if ($response->redirect()) {
                return $this->followed($request, $response, $client);
            }

            return $this->shown($request, $response);
        });
    }

    /**
     * Does the work, and says so in the way GitHub does when it cannot be reached or gives too much.
     *
     * @param  Closure(): HttpFoundation\Response  $work
     * @return HttpFoundation\Response
     */
    private function withinLimits(Closure $work): HttpFoundation\Response
    {
        try {
            return $this->stream->withinLimit($work);
        } catch (ConnectionException|PublicAddressRefused) {
            return new HttpFoundation\Response(status: HttpFoundation\Response::HTTP_BAD_GATEWAY);
        } catch (StreamLimitExceeded) {
            return new HttpFoundation\Response(status: HttpFoundation\Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
        }
    }

    /**
     * A client with the login and the headers GitHub needs, none of them written by the agent but the type of a file.
     */
    private function clientFor(GithubRestRequest $request, #[SensitiveParameter] string $token): PendingRequest
    {
        return $this->http->request()
            ->withHeaders([
                'Accept' => $request->accept,
                'Accept-Encoding' => 'identity',
                'User-Agent' => 'gh/journal',
                'X-GitHub-Api-Version' => '2022-11-28',
            ])
            ->withToken($token)
            ->timeout(GithubResponseStream::SECONDS_LIMIT)
            ->withOptions([
                'decode_content' => false,
                'stream' => $request->form()->isDefined(),
            ]);
    }

    /**
     * Sends the request, with its values written as JSON or the file it holds.
     */
    private static function send(PendingRequest $client, GithubRestRequest $request): Response
    {
        if ($request->isRead()) {
            return $client->get($request->address);
        }

        if ($request->isUpload()) {
            return self::upload($client, $request);
        }

        return $client->withBody(new GithubJson($request->values)->text(), 'application/json')->send($request->method, $request->address);
    }

    /**
     * Sends a file of a release as it is read.
     */
    private static function upload(PendingRequest $client, GithubRestRequest $request): Response
    {
        $file = $request->file->get();
        $body = new BoundedStream($file->content, self::FILE_LIMIT);

        return $client->withHeader('Content-Length', (string) $file->size)
            ->withBody($body, $file->type)
            ->post($request->address);
    }

    /**
     * What GitHub sends the request on to: the same address of the same repository, or a file it keeps elsewhere, which is
     * fetched without the login. Anything else is not there, such as an issue that moved to another repository.
     */
    private function followed(
        GithubRestRequest $request,
        Response $response,
        PendingRequest $client,
    ): HttpFoundation\Response {
        $address = $response->header('Location');

        if (! $request->isRead()) {
            return self::missing();
        }

        if (parse_url($address, PHP_URL_HOST) !== parse_url($request->address, PHP_URL_HOST)) {
            return $this->fileAt($request, $address);
        }

        if (! self::isSameAddress($request, $address, $client)) {
            return self::missing();
        }

        $moved = $client->get($address);

        if ($moved->redirect()) {
            return $this->fileAt($request, $moved->header('Location'));
        }

        return $this->shown($request, $moved);
    }

    /**
     * The file at the address outside the API; not there for a request that gives no file.
     */
    private function fileAt(GithubRestRequest $request, string $address): HttpFoundation\Response
    {
        $isFile = $request->route->isOf(GithubRestForm::File);

        if (! $isFile || parse_url($address, PHP_URL_HOST) === parse_url($request->address, PHP_URL_HOST)) {
            return self::missing();
        }

        $file = $this->http
            ->toPublicUrl($address, new ResponseSizeLimit(self::FILE_LIMIT), GithubResponseStream::SECONDS_LIMIT)
            ->get($address);

        return $this->stream->passOn($file);
    }

    /**
     * Whether the address is the one of the request in its own repository, by the number GitHub gives that.
     */
    private static function isSameAddress(GithubRestRequest $request, string $address, PendingRequest $client): bool
    {
        foreach ($request->path as $path) {
            $isNumbered = preg_match(self::NUMBERED, $address, $found) === 1;

            if (! $isNumbered || ! self::isWrittenAs($path->rest, $found[2])) {
                return false;
            }

            $named = $client->get("https://api.github.com/repos/{$path->address->fullName()}");

            if ($named->redirect() && preg_match(self::NUMBERED, $named->header('Location'), $renamed) === 1) {
                return $renamed[1] === $found[1];
            }

            return $named->successful() && (string) $named->json('id') === $found[1];
        }

        return false;
    }

    /**
     * Whether the words of an address lead to the path.
     */
    private static function isWrittenAs(GithubPath $path, string $written): bool
    {
        return GithubPath::read($written)->filter($path->equals(...))->isDefined();
    }

    /**
     * What may be shown of the response: a file or a text as it is, and of a record the fields of its type.
     */
    private function shown(GithubRestRequest $request, Response $response): HttpFoundation\Response
    {
        if ($response->notFound()) {
            return self::missing();
        }

        if (self::isFile($request, $response)) {
            return $this->stream->passOn($response);
        }

        $type = $response->successful() ? $request->route->gives : GithubRestRegistry::PROBLEM;
        $shown = $this->registry->cut($type, GithubJson::read($response->body())->value);

        return self::record($shown, $response->status(), $this->givenHeadersOf($request, $response));
    }

    /**
     * Whether the response is the file or the text the request may give in the place of a record.
     */
    private static function isFile(GithubRestRequest $request, Response $response): bool
    {
        $isRecord = str_starts_with($response->header('Content-Type'), 'application/json');

        return $response->successful() && $request->form()->isDefined() && ! $isRecord;
    }

    /**
     * What GitHub says of a record that is not there, without a header that sets one apart from another.
     */
    private static function missing(): HttpFoundation\Response
    {
        $problem = (object) [
            'message' => __('integrations.github_words.not_found'),
            'status' => '404',
        ];

        return self::record($problem, HttpFoundation\Response::HTTP_NOT_FOUND);
    }

    /**
     * A response with the record; an empty one when there is none.
     *
     * @param  mixed  $record
     * @param  int  $status
     * @param  array<string, string>  $headers
     * @return HttpFoundation\Response
     */
    private static function record(mixed $record, int $status, array $headers = []): HttpFoundation\Response
    {
        $response = new HttpFoundation\Response(status: $status, headers: [
            ...$headers,
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'no-store',
        ]);

        if ($record !== null) {
            $response->setContent(new GithubJson($record)->text());
        }

        return $response;
    }

    /**
     * The headers of the response the command line gets, with the name of the repository in the links to its next pages,
     * which GitHub writes by its number.
     *
     * @param  GithubRestRequest  $request
     * @param  Response  $response
     * @return array<string, string>
     */
    private function givenHeadersOf(GithubRestRequest $request, Response $response): array
    {
        $headers = [];

        foreach (self::GIVEN_HEADERS as $name) {
            foreach (Option::fromValue($response->header($name))->filter(filled(...)) as $value) {
                $headers[$name] = $value;
            }
        }

        foreach ($request->path as $path) {
            if (! array_key_exists('Link', $headers)) {
                continue;
            }

            $named = "https://api.github.com/repos/{$path->address->fullName()}";
            $links = preg_replace('#https://api\.github\.com/repositories/\d+#', $named, $headers['Link']);

            $headers['Link'] = (string) $links;
        }

        return $headers;
    }
}
