<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Process\Factory;

/**
 * Starts the program of a tunnel with its key, and without the settings of the journal.
 */
final readonly class TunnelStarter
{
    /**
     * The folder the program may write in, on the container's own disk.
     */
    private const string FOLDER = '/tmp';

    public function __construct(
        private Factory $processes,
        private TunnelClientFinder $clients,
        private TunnelKeySafe $keys,
    ) {}

    /**
     * Starts the program and gives it to follow.
     *
     * @param  JournalTunnel  $tunnel
     * @return RunningTunnel
     *
     * @throws SecretServiceUnreachable
     * @throws SecretUnreadable
     */
    public function start(JournalTunnel $tunnel): RunningTunnel
    {
        $client = $this->clients->clientOf($tunnel->provider);

        $lines = new TunnelLineReader($client);

        $process = $this->processes->newPendingProcess()
            ->env($this->environmentFor($client, $tunnel))
            ->path(self::FOLDER)
            ->forever()
            ->quietly()
            ->start($client->command($tunnel), $lines->record(...));

        return new RunningTunnel($process, $lines, $tunnel);
    }

    /**
     * What the program gets in its environment, the key of the tunnel included.
     *
     * @param  TunnelClient  $client
     * @param  JournalTunnel  $tunnel
     * @return array<string, string|false>
     *
     * @throws SecretServiceUnreachable
     * @throws SecretUnreadable
     */
    private function environmentFor(TunnelClient $client, JournalTunnel $tunnel): array
    {
        $key = $this->keys->open($tunnel);

        return [
            ...self::clearedSettings(),
            ...$client->environment($tunnel, $key),
            'HOME' => self::FOLDER,
        ];
    }

    /**
     * Every setting of the journal's own process taken out, as its passwords are no business of a program from outside.
     *
     * @return array<string, false>
     */
    private static function clearedSettings(): array
    {
        return array_fill_keys(array_keys([...getenv(), ...$_ENV]), false);
    }
}
