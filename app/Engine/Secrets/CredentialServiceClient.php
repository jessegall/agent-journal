<?php

declare(strict_types=1);

namespace App\Engine\Secrets;

use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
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
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 20;

    public function __construct(
        private Factory $http,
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

        return (string) $response->json('reference');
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

        return (string) $response->json('secret');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function erase(string $reference): void
    {
        $this->send('erase', ['reference' => $reference]);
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

        $isRefusal = $response->header(self::REFUSAL_HEADER) !== '';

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
        return $this->http->baseUrl('http://credentials')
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
