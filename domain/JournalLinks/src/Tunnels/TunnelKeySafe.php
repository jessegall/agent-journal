<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Records\RecordReference;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Closure;
use Domain\JournalLinks\Dto\SealedTunnelKey;
use Domain\JournalLinks\Models\JournalTunnel;
use SensitiveParameter;

/**
 * Seals the key of a tunnel, and opens it for the moment its program starts.
 */
final readonly class TunnelKeySafe
{
    public function __construct(private SecretStorage $secrets) {}

    /**
     * Seals the key for the tunnel with the id and gives the reference with it.
     *
     * @param  string  $tunnelId
     * @param  string  $key
     * @param  Closure(string, string): string  $seal
     * @return SealedTunnelKey
     *
     * @throws SecretServiceUnreachable
     */
    public function seal(string $tunnelId, #[SensitiveParameter] string $key, Closure $seal): SealedTunnelKey
    {
        return new SealedTunnelKey($tunnelId, $seal($key, self::ownerOf($tunnelId)));
    }

    /**
     * The key of a tunnel that has one.
     *
     * @param  JournalTunnel  $tunnel
     * @return string
     *
     * @throws SecretServiceUnreachable
     * @throws SecretUnreadable
     */
    public function open(JournalTunnel $tunnel): string
    {
        return $this->openReference($tunnel->key_reference->get(), $tunnel->id);
    }

    /**
     * The key under the reference, which was sealed for the tunnel with the id and may be one it no longer uses.
     *
     * @param  string  $reference
     * @param  string  $tunnelId
     * @return string
     *
     * @throws SecretServiceUnreachable
     * @throws SecretUnreadable
     */
    public function openReference(string $reference, string $tunnelId): string
    {
        return $this->secrets->open($reference, self::ownerOf($tunnelId));
    }

    /**
     * Whom the key is sealed for: the tunnel itself, as it is of the journal and of no user.
     */
    private static function ownerOf(string $tunnelId): string
    {
        return RecordReference::to(JournalTunnel::class, $tunnelId)->toText();
    }
}
