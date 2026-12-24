<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Records\RecordReference;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\JournalLinks\Models\JournalTunnel;
use SensitiveParameter;

/**
 * Seals the key of a tunnel, and opens it for the moment its program starts.
 */
final readonly class TunnelKeySafe
{
    public function __construct(private SecretStorage $secrets) {}

    /**
     * Seals the key for the tunnel and gives the reference that names it.
     *
     * @param  JournalTunnel  $tunnel
     * @param  string  $key
     * @return string
     *
     * @throws SecretServiceUnreachable
     */
    public function seal(JournalTunnel $tunnel, #[SensitiveParameter] string $key): string
    {
        return $this->secrets->seal($key, self::ownerOf($tunnel));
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
        return $this->secrets->open($tunnel->key_reference->get(), self::ownerOf($tunnel));
    }

    /**
     * Whom the key is sealed for: the tunnel itself, as it is of the journal and of no user.
     */
    private static function ownerOf(JournalTunnel $tunnel): string
    {
        return RecordReference::to(JournalTunnel::class, $tunnel->id)->toText();
    }
}
