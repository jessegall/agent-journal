<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\JournalLinks\Dto\NgrokLogEntry;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Support\Str;
use Override;
use SensitiveParameter;

/**
 * Ngrok, which leads an address of its own to the door. What it prints is never repeated: it writes a key it refuses
 * out in full.
 */
final readonly class NgrokClient implements TunnelClient
{
    private const string FILE = '/opt/sharing/bin/ngrok';

    private const string SETTINGS = 'resources/tunnels/ngrok.yml';

    private const string ADDRESS = '~^https://[a-z0-9.-]+$~iD';

    /**
     * How a line of its log starts; what it prints beside that is plain text.
     */
    private const string ENTRY = '/^\{/';

    /**
     * The codes of its refusals that are about the key: one that is none, one that is not valid, and none at all.
     */
    private const string NO_KEY = '/ERR_NGROK_(105|107|4018)\b/';

    /**
     * What it writes in its log once the tunnel is there.
     */
    private const string STARTED = '/^started tunnel$/D';

    /**
     * What it writes in its log once it reached its server, also when the line broke before.
     */
    private const string CONNECTED = '/^client session established$/D';

    /**
     * What it writes in its log when it lost its server or does not reach it.
     */
    private const string LOST = '~^(session closed, starting reconnect loop|failed to reconnect session|heartbeat timeout, terminating session)$~D';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function command(JournalTunnel $tunnel): array
    {
        $settings = dirname(__DIR__, 2).'/'.self::SETTINGS;

        // Its inspection would keep every request, with the codes in it.
        return [
            self::FILE,
            'http',
            TunnelDoor::ADDRESS,
            "--config={$settings}",
            '--inspect=false',
            '--log=stdout',
            '--log-format=json',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function environment(JournalTunnel $tunnel, #[SensitiveParameter] string $key): array
    {
        return ['NGROK_AUTHTOKEN' => $key];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(#[SensitiveParameter] string $line): Option
    {
        if (preg_match(self::NO_KEY, $line) === 1) {
            return new Some(new TunnelReading(TunnelStatus::Refused));
        }

        if (preg_match(self::ENTRY, $line) !== 1 || ! Str::isJson($line)) {
            return new None();
        }

        return self::readEntry(NgrokLogEntry::from(json_decode($line, associative: true)));
    }

    /**
     * What an entry of its log says of the tunnel; none for one that says nothing of it.
     *
     * @param  NgrokLogEntry  $entry
     * @return Option<TunnelReading>
     */
    private static function readEntry(NgrokLogEntry $entry): Option
    {
        return match (true) {
            $entry->hasMessage(self::STARTED) => self::opened($entry),
            $entry->hasMessage(self::CONNECTED) => new Some(new TunnelReading(TunnelStatus::Open)),
            $entry->hasMessage(self::LOST) => new Some(new TunnelReading(TunnelStatus::Stopped)),
            default => new None(),
        };
    }

    /**
     * The open tunnel with the address the entry gives; none for one that is no address of the internet.
     *
     * @param  NgrokLogEntry  $entry
     * @return Option<TunnelReading>
     */
    private static function opened(NgrokLogEntry $entry): Option
    {
        return $entry->url
            ->filter(static fn (mixed $url): bool => is_string($url) && preg_match(self::ADDRESS, $url) === 1)
            ->map(static fn (string $url): TunnelReading => new TunnelReading(TunnelStatus::Open, new Some($url)));
    }
}
