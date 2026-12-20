<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\Exceptions\TransportFailure;
use App\Engine\Http\PublicLink;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\IntegrationToolData;
use Domain\Integrations\Dto\IntegrationIdentity;
use Domain\Integrations\Dto\IntegrationItem;
use Domain\Integrations\Dto\ServiceRequest;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/**
 * Sends the journal's requests to a service at the host its checked file names, and refuses every answer it cannot
 * trust: a limit, a redirect, an answer too large or one that holds what it should not.
 */
final readonly class IntegrationClient
{
    /**
     * The most bytes of an identity or a single record.
     */
    public const int RECORD_BYTE_LIMIT = 1_048_576;

    /**
     * The most bytes of a list of records.
     */
    public const int LIST_BYTE_LIMIT = 16_777_216;

    /**
     * The path a GraphQL service answers queries at.
     */
    private const string GRAPHQL_PATH = '/graphql';

    /**
     * The code a GraphQL error carries when the service limits the journal.
     */
    private const string RATE_LIMITED = 'RATELIMITED';

    /**
     * The code a GraphQL error carries when the key does not sign in.
     */
    private const string SIGN_IN_FAILED = 'AUTHENTICATION_ERROR';

    /**
     * The most items a read gives.
     */
    public const int ITEM_LIMIT = 20;

    /**
     * The most characters an item's title holds.
     */
    private const int TITLE_CHARACTER_LIMIT = 300;

    /**
     * The most characters an item's detail holds.
     */
    private const int DETAIL_CHARACTER_LIMIT = 120;

    /**
     * The seconds the journal waits for the service to answer.
     */
    private const int SECONDS_LIMIT = 20;

    /**
     * The seconds the journal waits to reach the service.
     */
    private const int CONNECT_SECONDS_LIMIT = 5;

    /**
     * The deepest nesting a JSON answer may have.
     */
    private const int JSON_DEPTH_LIMIT = 32;

    /**
     * The most characters of an account's id at the service.
     */
    private const int ID_CHARACTER_LIMIT = 64;

    /**
     * The most characters of a login.
     */
    private const int LOGIN_CHARACTER_LIMIT = 120;

    /**
     * Characters a name from a service never holds: control and direction marks.
     */
    private const string HIDDEN_CHARACTERS = '/[\p{Cc}\p{Cf}]/u';

    public function __construct(
        private PrivateHttpClient $http,
        private DnsHostResolver $hosts,
    ) {}

    /**
     * Who the service says the token belongs to; refused when it does not accept the token or answers without a
     * plain id and login.
     */
    public function identityOf(
        IntegrationManifestData $service,
        #[SensitiveParameter] string $token,
    ): IntegrationIdentity {
        $user = $this->identityRecordOf($service, $token);
        $remoteId = $this->idOf($service, $user[$service->signIn->subject] ?? null, $token);
        $login = $this->textOf($service, $user[$service->signIn->login] ?? null, self::LOGIN_CHARACTER_LIMIT, $token);

        return new IntegrationIdentity($remoteId, $login);
    }

    /**
     * The first items of the list the read declares, each with its title and detail; refused as a wrong answer when
     * one of them is not an object with plain texts in both, and as a refused token when the service turns it down.
     *
     * @param  IntegrationManifestData  $service
     * @param  IntegrationToolData  $tool
     * @param  string  $token
     * @return list<IntegrationItem>
     */
    public function itemsOf(
        IntegrationManifestData $service,
        IntegrationToolData $tool,
        #[SensitiveParameter] string $token,
    ): array {
        $entries = $this->entriesOf($service, $tool, $token);

        if (! array_is_list($entries)) {
            throw IntegrationAccountRefused::unusableResponse($service->name);
        }

        $items = [];

        foreach (array_slice($entries, 0, self::ITEM_LIMIT) as $entry) {
            $items[] = $this->itemOf($entry, $service, $tool, $token);
        }

        return $items;
    }

    /**
     * The title and the detail of one item of the list; refused as a wrong answer when it is no object.
     */
    private function itemOf(
        mixed $item,
        IntegrationManifestData $service,
        IntegrationToolData $tool,
        #[SensitiveParameter] string $token,
    ): IntegrationItem {
        if (! is_array($item)) {
            throw IntegrationAccountRefused::unusableResponse($service->name);
        }

        $title = $this->textOf($service, $item[$tool->title] ?? null, self::TITLE_CHARACTER_LIMIT, $token);
        $detail = $this->textOf($service, $item[$tool->detail] ?? null, self::DETAIL_CHARACTER_LIMIT, $token);

        return new IntegrationItem($title, $detail);
    }

    /**
     * The service's answer to the read with the token; refused with Try again when it limits the journal or cannot be
     * reached, and as a wrong answer when it redirects or answers with more than the limit.
     */
    public function get(
        IntegrationManifestData $service,
        ServiceRequest $read,
        #[SensitiveParameter] string $token,
    ): Response {
        return $this->send(
            $service,
            $read,
            static fn (PendingRequest $request): Response => $request->withToken($token)
                ->get($read->path, $read->query),
        );
    }

    /**
     * The service's answer to a request to create a record with the token, its values sent as JSON; refused as a read
     * is.
     *
     * @param  IntegrationManifestData  $service
     * @param  ServiceRequest  $write
     * @param  string  $token
     * @param  array<string, mixed>  $values
     * @return Response
     */
    public function post(
        IntegrationManifestData $service,
        ServiceRequest $write,
        #[SensitiveParameter] string $token,
        array $values,
    ): Response {
        return $this->send(
            $service,
            $write,
            static fn (PendingRequest $request): Response => $request->withToken($token)->post($write->path, $values),
        );
    }

    /**
     * The answer's JSON object as an array; refused as a wrong answer for anything else.
     *
     * @param  IntegrationManifestData  $service
     * @param  Response  $response
     * @return array<array-key, mixed>
     */
    public function objectOf(IntegrationManifestData $service, Response $response): array
    {
        if (! json_validate($response->body(), self::JSON_DEPTH_LIMIT)) {
            throw IntegrationAccountRefused::unusableResponse($service->name);
        }

        $decoded = $response->json();

        if (! is_array($decoded)) {
            throw IntegrationAccountRefused::unusableResponse($service->name);
        }

        return $decoded;
    }

    /**
     * A plain text from the service: a nonblank string within the limit, without hidden characters and without the
     * token; refused as a wrong answer for anything else.
     */
    public function textOf(
        IntegrationManifestData $service,
        mixed $value,
        int $characterLimit,
        #[SensitiveParameter] string $token,
    ): string {
        $isText = is_string($value) && Option::fromValue(trim($value))->isDefined();
        $isPlain = $isText && mb_strlen($value) <= $characterLimit;
        $isClean = $isPlain && preg_match(self::HIDDEN_CHARACTERS, $value) === 0 && ! str_contains($value, $token);

        if (! $isClean) {
            throw IntegrationAccountRefused::unusableResponse($service->name);
        }

        return $value;
    }

    /**
     * The record that names the token's identity: the answer to the identity path, or the identity field of a GraphQL
     * answer.
     *
     * @param  IntegrationManifestData  $service
     * @param  string  $token
     * @return array<array-key, mixed>
     */
    private function identityRecordOf(IntegrationManifestData $service, #[SensitiveParameter] string $token): array
    {
        $signIn = $service->signIn;

        if ($service->signsInWithBearer()) {
            return $this->bearerResponseOf($service, ServiceRequest::record($signIn->identity), $token);
        }

        $data = $this->graphqlDataOf($service, "{$signIn->identity} { {$signIn->subject} {$signIn->login} }", $token);

        return $this->arrayOf($service, $data[$signIn->identity] ?? null);
    }

    /**
     * The rows of a list as the service answers them: the answer to the read's path, or the first nodes of a GraphQL
     * connection with only the title and detail fields.
     *
     * @param  IntegrationManifestData  $service
     * @param  IntegrationToolData  $tool
     * @param  string  $token
     * @return array<array-key, mixed>
     */
    private function entriesOf(
        IntegrationManifestData $service,
        IntegrationToolData $tool,
        #[SensitiveParameter] string $token,
    ): array {
        if ($service->signsInWithBearer()) {
            return $this->bearerResponseOf($service, ServiceRequest::record($tool->source), $token);
        }

        $limit = self::ITEM_LIMIT;
        $selection = "{$tool->source}(first: {$limit}) { nodes { {$tool->title} {$tool->detail} } }";

        $data = $this->graphqlDataOf($service, $selection, $token);
        $connection = $this->arrayOf($service, $data[$tool->source] ?? null);

        return $this->arrayOf($service, $connection['nodes'] ?? null);
    }

    /**
     * The decoded answer to a bearer GET; refused as a refused token when the service turns the token down.
     *
     * @param  IntegrationManifestData  $service
     * @param  ServiceRequest  $read
     * @param  string  $token
     * @return array<array-key, mixed>
     */
    private function bearerResponseOf(
        IntegrationManifestData $service,
        ServiceRequest $read,
        #[SensitiveParameter] string $token,
    ): array {
        $response = $this->get($service, $read, $token);

        if ($response->clientError()) {
            throw IntegrationAccountRefused::tokenRefused($service->name);
        }

        return $this->objectOf($service, $response);
    }

    /**
     * The data of a GraphQL query of the selection, sent with the raw key; refused as throttled, as a refused token or
     * as a wrong answer when the answer holds errors, even beside its data.
     *
     * @param  IntegrationManifestData  $service
     * @param  string  $selection
     * @param  string  $token
     * @return array<array-key, mixed>
     */
    private function graphqlDataOf(
        IntegrationManifestData $service,
        string $selection,
        #[SensitiveParameter] string $token,
    ): array {
        $body = ['query' => "query { {$selection} }"];

        $response = $this->send(
            $service,
            ServiceRequest::record(self::GRAPHQL_PATH),
            static fn (PendingRequest $request): Response => $request
                ->withHeaders(['Authorization' => $token])
                ->post(self::GRAPHQL_PATH, $body),
        );

        $data = $this->objectOf($service, $response);

        foreach (Option::fromArraysValue($data, 'errors') as $errors) {
            throw $this->refusalOf($service, $errors);
        }

        if ($response->clientError()) {
            throw IntegrationAccountRefused::tokenRefused($service->name);
        }

        return $this->arrayOf($service, $data['data'] ?? null);
    }

    /**
     * The refusal GraphQL errors stand for: throttled for a rate limit, a refused token for a failed sign-in, and a
     * wrong answer for any other.
     */
    private function refusalOf(IntegrationManifestData $service, mixed $errors): IntegrationAccountRefused
    {
        $codes = self::codesOf($errors);

        if (in_array(self::RATE_LIMITED, $codes, true)) {
            return IntegrationAccountRefused::throttled($service->name);
        }

        if (in_array(self::SIGN_IN_FAILED, $codes, true)) {
            return IntegrationAccountRefused::tokenRefused($service->name);
        }

        return IntegrationAccountRefused::unusableResponse($service->name);
    }

    /**
     * The codes the GraphQL errors name in their extensions; none for any other shape.
     *
     * @param  mixed  $errors
     * @return list<string>
     */
    private static function codesOf(mixed $errors): array
    {
        $codes = [];

        if (! is_array($errors)) {
            return $codes;
        }

        foreach ($errors as $error) {
            foreach (self::codeOf($error) as $code) {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    /**
     * The code a GraphQL error names in its extensions; none for any other shape.
     *
     * @param  mixed  $error
     * @return Option<string>
     */
    private static function codeOf(mixed $error): Option
    {
        $code = data_get($error, 'extensions.code');

        return Option::fromValue($code)->filter(is_string(...));
    }

    /**
     * The value as an array; refused as a wrong answer for anything else.
     *
     * @param  IntegrationManifestData  $service
     * @param  mixed  $value
     * @return array<array-key, mixed>
     */
    private function arrayOf(IntegrationManifestData $service, mixed $value): array
    {
        if (! is_array($value)) {
            throw IntegrationAccountRefused::unusableResponse($service->name);
        }

        return $value;
    }

    /**
     * The service's answer to the request the call sends; refused with Try again when it limits the journal or cannot
     * be reached, and as a wrong answer when it redirects or answers with more than the read's limit.
     *
     * @param  IntegrationManifestData  $service
     * @param  ServiceRequest  $read
     * @param  Closure(PendingRequest): Response  $call
     * @return Response
     */
    private function send(IntegrationManifestData $service, ServiceRequest $read, Closure $call): Response
    {
        $limit = new ResponseSizeLimit($read->byteLimit);

        try {
            $response = $call($this->request($service, $limit));
        } catch (ConnectionException|RequestException|TransferException $failed) {
            $this->assertWithinLimit($service, $limit);

            throw IntegrationAccountRefused::unreachable($service->name, new Some(TransportFailure::of($failed)));
        }

        $this->assertUsable($service, $response, $read->byteLimit);

        return $response;
    }

    /**
     * An account's id at the service: a positive number or a plain text.
     */
    private function idOf(IntegrationManifestData $service, mixed $value, #[SensitiveParameter] string $token): string
    {
        if (is_int($value) && $value > 0) {
            return (string) $value;
        }

        return $this->textOf($service, $value, self::ID_CHARACTER_LIMIT, $token);
    }

    /**
     * A request to the service's host, tied to the public address it was checked at, that follows no redirect, uses
     * no proxy or kept connection and stops past the limit.
     */
    private function request(IntegrationManifestData $service, ResponseSizeLimit $limit): PendingRequest
    {
        return $this->http->toPublicLink($this->linkOf($service))
            ->acceptJson()
            ->connectTimeout(self::CONNECT_SECONDS_LIMIT)
            ->timeout(self::SECONDS_LIMIT)
            ->withOptions([
                'decode_content' => true,
                'progress' => $limit,
            ]);
    }

    /**
     * The service's host as a checked public link; refused as unavailable when it does not lead to the public internet.
     */
    private function linkOf(IntegrationManifestData $service): PublicLink
    {
        try {
            return PublicLink::of("https://{$service->host}", $this->hosts);
        } catch (PublicAddressRefused $refused) {
            throw IntegrationAccountRefused::notPublic($service->name, $refused);
        }
    }

    /**
     * Refuses an answer the journal does not use: a limit, a failure of the service, a redirect or one too large.
     */
    private function assertUsable(IntegrationManifestData $service, Response $response, int $byteLimit): void
    {
        if ($this->isThrottled($response)) {
            throw IntegrationAccountRefused::throttled($service->name);
        }

        if ($response->serverError()) {
            throw IntegrationAccountRefused::unreachable($service->name);
        }

        $isRedirect = $response->redirect();
        $isTooLarge = strlen($response->body()) > $byteLimit;

        if ($isRedirect || $isTooLarge) {
            throw IntegrationAccountRefused::unusableResponse($service->name);
        }
    }

    /**
     * Refuses an answer that grew past its limit as a wrong answer.
     */
    private function assertWithinLimit(IntegrationManifestData $service, ResponseSizeLimit $limit): void
    {
        if ($limit->wasExceeded()) {
            throw IntegrationAccountRefused::unusableResponse($service->name);
        }
    }

    /**
     * Whether the service requires the journal to wait: too many requests, no quota left, or a limit on bursts that
     * answers 403 while quota is left.
     */
    private function isThrottled(Response $response): bool
    {
        $isForbidden = $response->status() === 403;
        $hasWait = Option::fromValue($response->header('Retry-After'))->isDefined();
        $hasNoQuota = $response->header('X-RateLimit-Remaining') === '0';
        $namesLimit = str_contains(mb_strtolower($response->body()), 'rate limit');

        return $response->tooManyRequests() || ($isForbidden && ($hasWait || $hasNoQuota || $namesLimit));
    }
}
