<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use App\Engine\SignIns\Dto\SignIn;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Dto\TunnelRequest;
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
        private TunnelKeySafe $keys,
    ) {}

    /**
     * Starts the program of the service and gives it to follow.
     *
     * @param  Tunnel  $service
     * @param  JournalTunnel  $tunnel
     * @return RunningTunnel
     *
     * @throws SecretServiceUnreachable
     * @throws SecretUnreadable
     */
    public function start(Tunnel $service, JournalTunnel $tunnel): RunningTunnel
    {
        $request = new TunnelRequest($tunnel->name, TunnelDoor::ADDRESS, $tunnel->signInDetails());
        $lines = new TunnelLineReader($service, $request->signIn->address);

        $process = $this->processes->newPendingProcess()
            ->env($this->environmentFor($service, $tunnel))
            ->path(self::FOLDER)
            ->forever()
            ->quietly()
            ->start($service->command($request), $lines->record(...));

        return new RunningTunnel($process, $lines, $tunnel);
    }

    /**
     * What the program gets in its environment, the key of the tunnel included.
     *
     * @param  Tunnel  $service
     * @param  JournalTunnel  $tunnel
     * @return array<string, string|false>
     *
     * @throws SecretServiceUnreachable
     * @throws SecretUnreadable
     */
    private function environmentFor(Tunnel $service, JournalTunnel $tunnel): array
    {
        $signIn = new SignIn($this->keys->open($tunnel), $tunnel->signInDetails(), $tunnel->is_key_shared);

        return [
            ...self::clearedSettings(),
            ...$service->environment($signIn),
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
