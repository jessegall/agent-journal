<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\Exceptions\TransportFailure;
use App\Engine\Http\ResponseSizeLimit;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Integrations\Dto\ServiceServer;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;

/**
 * Sends a request to the server of a service on the public internet, and refuses every answer that cannot be trusted: a
 * limit, a redirect, an answer too large or one that is no JSON.
 */
final readonly class ServiceTransport
{
    /**
     * The seconds the journal waits for the service to answer.
     */
    private const int SECONDS_LIMIT = 20;

    /**
     * The deepest nesting a JSON answer may have.
     */
    private const int JSON_DEPTH_LIMIT = 32;

    public function __construct(private PrivateHttpClient $http) {}

    /**
     * The JSON values of the answer; refused as a wrong answer for anything else.
     *
     * @param  ServiceServer  $server
     * @param  Response  $response
     * @return array<array-key, mixed>
     */
    public function valuesOf(ServiceServer $server, Response $response): array
    {
        $isJson = json_validate($response->body(), self::JSON_DEPTH_LIMIT);
        $decoded = $isJson ? $response->json() : null;

        throw_unless(is_array($decoded), IntegrationAccountRefused::unusableResponse($server->name));

        return $decoded;
    }

    /**
     * The service's answer to the request the call sends; refused with Try again when it limits the journal or cannot
     * be reached, and as a wrong answer when it redirects or answers with more than the limit.
     *
     * @param  ServiceServer  $server
     * @param  int  $byteLimit
     * @param  Closure(PendingRequest): Response  $call
     * @return Response
     */
    public function send(ServiceServer $server, int $byteLimit, Closure $call): Response
    {
        $limit = new ResponseSizeLimit($byteLimit);

        try {
            $response = $call($this->request($server, $limit));
        } catch (ConnectionException|RequestException|TransferException $failed) {
            $this->assertWithinLimit($server, $limit);

            throw IntegrationAccountRefused::unreachable($server->name, new Some(TransportFailure::of($failed)));
        }

        $this->assertUsable($server, $response, $byteLimit);

        return $response;
    }

    /**
     * A request to the service's host, tied to the public address it was checked at, that follows no redirect, uses
     * no proxy or kept connection and stops past the limit; refused when the host does not lead to the public internet.
     */
    private function request(ServiceServer $server, ResponseSizeLimit $limit): PendingRequest
    {
        try {
            return $this->http->toPublicServer("https://{$server->host}", $limit, self::SECONDS_LIMIT)
                ->acceptJson()
                ->withOptions(['decode_content' => true]);
        } catch (PublicAddressRefused $refused) {
            throw IntegrationAccountRefused::notPublic($server->name, $refused);
        }
    }

    /**
     * Refuses an answer the journal does not use: a limit, a failure of the service, a redirect or one too large.
     */
    private function assertUsable(ServiceServer $server, Response $response, int $byteLimit): void
    {
        if ($this->isThrottled($response)) {
            throw IntegrationAccountRefused::throttled($server->name);
        }

        if ($response->serverError()) {
            throw IntegrationAccountRefused::unreachable($server->name);
        }

        $isRedirect = $response->redirect();
        $isTooLarge = strlen($response->body()) > $byteLimit;

        if ($isRedirect || $isTooLarge) {
            throw IntegrationAccountRefused::unusableResponse($server->name);
        }
    }

    /**
     * Refuses an answer that grew past its limit as a wrong answer.
     */
    private function assertWithinLimit(ServiceServer $server, ResponseSizeLimit $limit): void
    {
        if ($limit->wasExceeded()) {
            throw IntegrationAccountRefused::unusableResponse($server->name);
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
