<?php

declare(strict_types=1);

namespace App\Engine\Secrets;

use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\TransportFailure;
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
        $reference = $this->textOf('seal', 'reference', $response);

        if (preg_match(self::REFERENCE_FORMAT, $reference) !== 1) {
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

        if (self::isRefusal($response)) {
            throw SecretUnreadable::refused();
        }

        return $this->textOf('open', 'secret', $response);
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
            return $this->service()->post("credentials/{$operation}", $sent);
        } catch (ConnectionException $failure) {
            throw SecretServiceUnreachable::during($operation, TransportFailure::of($failure));
        }
    }

    /**
     * The one text the container gives back for the operation; a reply that holds anything else is refused.
     */
    private function textOf(string $operation, string $name, Response $response): string
    {
        $failure = SecretServiceUnreachable::failedWith($operation, $response->status());

        return Option::fromValue($response->json($name))
            ->filter(is_string(...))
            ->filter(static fn (string $text): bool => $response->json() === [$name => $text])
            ->filter(static fn (): bool => $response->status() === 200)
            ->getOrThrow($failure);
    }

    /**
     * Whether the response is the container's own refusal to open a secret: its status, its header and no content.
     */
    private static function isRefusal(Response $response): bool
    {
        return $response->status() === 422
            && $response->header(self::REFUSAL_HEADER) === self::UNREADABLE
            && Option::fromValue($response->json())->isEmpty();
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
}
