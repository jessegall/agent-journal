<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\PublicLink;
use Domain\Integrations\Data\IntegrationItemData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\IntegrationToolData;
use Domain\Integrations\Dto\IntegrationIdentity;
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
        if (! $service->signsInWithBearer()) {
            throw IntegrationAccountRefused::unavailable();
        }

        $response = $this->get($service, ServiceRequest::record($service->signIn->identity), $token);

        if ($response->clientError()) {
            throw IntegrationAccountRefused::tokenRefused($service->name);
        }

        $person = $this->objectOf($service, $response);
        $remoteId = $this->idOf($service, $person[$service->signIn->subject] ?? null, $token);
        $login = $this->textOf($service, $person[$service->signIn->login] ?? null, self::LOGIN_CHARACTER_LIMIT, $token);

        return IntegrationIdentity::from(['remoteId' => $remoteId, 'login' => $login]);
    }

    /**
     * The first items of the list the read declares, each with its title and detail; refused as a wrong answer when
     * one of them is not an object with plain texts in both, and as a refused token when the service turns it down.
     *
     * @param  IntegrationManifestData  $service
     * @param  IntegrationToolData  $tool
     * @param  string  $token
     * @return list<IntegrationItemData>
     */
    public function itemsOf(
        IntegrationManifestData $service,
        IntegrationToolData $tool,
        #[SensitiveParameter] string $token,
    ): array {
        $response = $this->get($service, ServiceRequest::record($tool->source), $token);

        if ($response->clientError()) {
            throw IntegrationAccountRefused::tokenRefused($service->name);
        }

        $rows = $this->objectOf($service, $response);

        if (! array_is_list($rows)) {
            throw IntegrationAccountRefused::wrongAnswer($service->name);
        }

        $items = [];

        foreach (array_slice($rows, 0, self::ITEM_LIMIT) as $row) {
            if (! is_array($row)) {
                throw IntegrationAccountRefused::wrongAnswer($service->name);
            }

            $title = $this->textOf($service, $row[$tool->title] ?? null, self::TITLE_CHARACTER_LIMIT, $token);
            $detail = $this->textOf($service, $row[$tool->detail] ?? null, self::DETAIL_CHARACTER_LIMIT, $token);
            $items[] = IntegrationItemData::from(['title' => $title, 'detail' => $detail]);
        }

        return $items;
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
        $limit = new AnswerSizeLimit($read->byteLimit);

        try {
            $response = $this->request($service, $limit)->withToken($token)->get($read->path, $read->query);
        } catch (ConnectionException|RequestException|TransferException $failed) {
            $this->assertWithinLimit($service, $limit);

            throw IntegrationAccountRefused::notAnswering($service->name, $failed);
        }

        $this->assertAnswered($service, $response, $read->byteLimit);

        return $response;
    }

    /**
     * The answer's JSON object as an array; refused as a wrong answer for anything else.
     *
     * @return array<array-key, mixed>
     */
    public function objectOf(IntegrationManifestData $service, Response $response): array
    {
        $body = $response->body();

        if (! json_validate($body, self::JSON_DEPTH_LIMIT)) {
            throw IntegrationAccountRefused::wrongAnswer($service->name);
        }

        $decoded = json_decode($body, true);

        if (! is_array($decoded)) {
            throw IntegrationAccountRefused::wrongAnswer($service->name);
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
        $isPlain = is_string($value) && trim($value) !== '' && mb_strlen($value) <= $characterLimit;
        $isClean = $isPlain && preg_match(self::HIDDEN_CHARACTERS, $value) === 0 && ! str_contains($value, $token);

        if (! $isClean) {
            throw IntegrationAccountRefused::wrongAnswer($service->name);
        }

        return $value;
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
    private function request(IntegrationManifestData $service, AnswerSizeLimit $limit): PendingRequest
    {
        $link = $this->linkOf($service);
        $options = [
            'decode_content' => true,
            'progress' => $limit,
        ];

        return $this->http->toPublicLink($link)->baseUrl($link->url)->acceptJson()
            ->connectTimeout(self::CONNECT_SECONDS_LIMIT)
            ->timeout(self::SECONDS_LIMIT)
            ->withOptions($options);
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
    private function assertAnswered(IntegrationManifestData $service, Response $response, int $byteLimit): void
    {
        if ($this->isThrottled($response)) {
            throw IntegrationAccountRefused::throttled($service->name);
        }

        if ($response->serverError()) {
            throw IntegrationAccountRefused::notAnswering($service->name);
        }

        $isRedirect = $response->redirect();
        $isTooLarge = strlen($response->body()) > $byteLimit;

        if ($isRedirect || $isTooLarge) {
            throw IntegrationAccountRefused::wrongAnswer($service->name);
        }
    }

    /**
     * Refuses an answer that grew past its limit as a wrong answer.
     */
    private function assertWithinLimit(IntegrationManifestData $service, AnswerSizeLimit $limit): void
    {
        if ($limit->wasExceeded()) {
            throw IntegrationAccountRefused::wrongAnswer($service->name);
        }
    }

    /**
     * Whether the service asks the journal to wait: too many requests, no quota left, or a limit on bursts that
     * answers 403 while quota is left.
     */
    private function isThrottled(Response $response): bool
    {
        $isForbidden = $response->status() === 403;
        $hasWait = $response->header('Retry-After') !== '';
        $hasNoQuota = $response->header('X-RateLimit-Remaining') === '0';
        $namesLimit = str_contains(mb_strtolower($response->body()), 'rate limit');

        return $response->tooManyRequests() || ($isForbidden && ($hasWait || $hasNoQuota || $namesLimit));
    }
}
