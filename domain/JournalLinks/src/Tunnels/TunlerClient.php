<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Models\JournalTunnel;
use Override;
use SensitiveParameter;

/**
 * Tunler, which leads a name on a server of the user's own to the door. The name stays with the account that took it
 * first, so the address is the same at each start.
 */
final readonly class TunlerClient implements TunnelClient
{
    private const string FILE = '/opt/sharing/bin/tunler';

    private const string ADDRESS = '~ tunnel up: (https://[a-z0-9.-]+) -> ~i';

    /**
     * What it prints when it lost its server, before it tries again.
     */
    private const string TRIES_AGAIN = '/; reconnecting in /';

    /**
     * How the refusal of a key ends, or what it says without one.
     */
    private const string NO_KEY = '~^rejected by server: .*\(401 |^not logged in to ~';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function command(JournalTunnel $tunnel): array
    {
        // The inspector would keep every request, with the codes in it.
        return [self::FILE, 'connect', TunnelDoor::ADDRESS, "--domain={$tunnel->name}", '--no-save', '--inspect=0'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function environment(JournalTunnel $tunnel, #[SensitiveParameter] string $key): array
    {
        return [
            'TUNLER_HOST' => $tunnel->server->get(),
            'TUNLER_SECRET' => $key,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(#[SensitiveParameter] string $line): Option
    {
        if (preg_match(self::ADDRESS, $line, $found) === 1) {
            return new Some(new TunnelReading(TunnelStatus::Open, new Some($found[1])));
        }

        if (preg_match(self::NO_KEY, $line) === 1) {
            return new Some(new TunnelReading(TunnelStatus::Refused));
        }

        if (preg_match(self::TRIES_AGAIN, $line) === 1) {
            return new Some(new TunnelReading(TunnelStatus::Stopped));
        }

        return new None();
    }
}
