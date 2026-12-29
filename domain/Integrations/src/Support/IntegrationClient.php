<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use Closure;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\IntegrationToolData;
use Domain\Integrations\Dto\IntegrationIdentity;
use Domain\Integrations\Dto\IntegrationItem;
use Domain\Integrations\Dto\ServiceRequest;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;
use Illuminate\Container\Attributes\Scoped;

/**
 * Sends the journal's requests to a service at the host its checked file names, and refuses every answer it cannot
 * trust: a limit, a redirect, an answer too large or one that holds what it should not.
 */
#[Scoped]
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

    public function __construct(private ServiceTransport $transport) {}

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
        $entries = $this->bearerResponseOf($service, ServiceRequest::record($tool->source), $token);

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
     * The service's answer to the read without a token, as anybody gets it.
     */
    public function responseWithoutToken(IntegrationManifestData $service, ServiceRequest $read): Response
    {
        return $this->send(
            $service,
            $read,
            static fn (PendingRequest $request): Response => $request->get($read->path, $read->query),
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
        return $this->transport->valuesOf($service->server(), $response);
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
     * The record that names the token's identity: the answer to the identity path.
     *
     * @param  IntegrationManifestData  $service
     * @param  string  $token
     * @return array<array-key, mixed>
     */
    private function identityRecordOf(IntegrationManifestData $service, #[SensitiveParameter] string $token): array
    {
        return $this->bearerResponseOf($service, ServiceRequest::record($service->signIn->identity), $token);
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
     * The service's answer to the request the call sends; refused as the transport refuses it.
     *
     * @param  IntegrationManifestData  $service
     * @param  ServiceRequest  $read
     * @param  Closure(PendingRequest): Response  $call
     * @return Response
     */
    private function send(IntegrationManifestData $service, ServiceRequest $read, Closure $call): Response
    {
        return $this->transport->send($service->server(), $read->byteLimit, $call);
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
}
