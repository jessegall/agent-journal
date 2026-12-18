<?php

declare(strict_types=1);

namespace App\Engine\Secrets;

use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Options\Option;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Override;
use SensitiveParameter;

/**
 * The app's side of the credentials container: each operation is one post on the container's Unix socket, and the
 * container's key never leaves it.
 */
final readonly class CredentialServiceClient implements SecretStorage
{
    /**
     * The answer header that carries the reason the container refused an operation.
     */
    public const string REFUSAL_HEADER = 'X-Credential-Refusal';

    /**
     * The unreadable.
     */
    public const string UNREADABLE = 'unreadable';

    /**
     * The shape of a reference the container gives a sealed secret.
     */
    private const string REFERENCE_FORMAT = '/\Ak[0-9]+-[0-9a-z]{26}\z/';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 20;

    public function __construct(
        private PrivateHttpClient $http,
        #[Config('journal.secrets.socket')]
        private string $socket,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function seal(#[SensitiveParameter] string $secret, string $owner): string
    {
        $sent = [
            'secret' => $secret,
            'owner' => $owner,
        ];

        $response = $this->send('seal', $sent);
        $reference = $response->json('reference');

        if (! is_string($reference) || preg_match(self::REFERENCE_FORMAT, $reference) !== 1) {
            throw SecretServiceUnreachable::failedWith('seal', 502);
        }

        return $reference;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(string $reference, string $owner): string
    {
        $sent = [
            'reference' => $reference,
            'owner' => $owner,
        ];

        $response = $this->send('open', $sent);

        if ($response->header(self::REFUSAL_HEADER) === self::UNREADABLE) {
            throw SecretUnreadable::at($reference);
        }

        $secret = $response->json('secret');

        if (! is_string($secret) || Option::fromValue($secret)->isEmpty()) {
            throw SecretServiceUnreachable::failedWith('open', 502);
        }

        return $secret;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function erase(string $reference): void
    {
        $response = $this->send('erase', ['reference' => $reference]);

        if ($response->status() !== 204) {
            throw SecretServiceUnreachable::failedWith('erase', $response->status());
        }
    }

    /**
     * Posts the operation to the container and gives its answer, failing when the container is not reached.
     *
     * @param  string  $operation
     * @param  array<string, string>  $sent
     * @return Response
     */
    private function send(string $operation, #[SensitiveParameter] array $sent): Response
    {
        try {
            $response = $this->service()->post("credentials/{$operation}", $sent);
        } catch (ConnectionException $failure) {
            throw SecretServiceUnreachable::during($operation, $failure);
        }

        $isRefusal = Option::fromValue($response->header(self::REFUSAL_HEADER))->isDefined();

        if ($this->isUnexpectedFailure($response, $isRefusal)) {
            throw SecretServiceUnreachable::failedWith($operation, $response->status());
        }

        return $response;
    }

    /**
     * A request to the container's socket.
     */
    private function service(): PendingRequest
    {
        return $this->http->request()->baseUrl('http://credentials')
            ->acceptJson()
            ->timeout(self::SECONDS_LIMIT)
            ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $this->socket]]);
    }

    /**
     * Whether the answer failed and was no refusal of the service.
     */
    private function isUnexpectedFailure(Response $response, bool $isRefusal): bool
    {
        return ! $response->successful() && ! $isRefusal;
    }
}
