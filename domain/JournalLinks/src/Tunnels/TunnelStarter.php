<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Process\Factory;

/**
 * Starts the program of a tunnel with its key, and with nothing else the journal knows.
 */
final readonly class TunnelStarter
{
    /**
     * The folder the program may write in, on the container's own disk.
     */
    private const string FOLDER = '/tmp';

    public function __construct(
        private Factory $processes,
        private TunnelProgramFinder $programs,
        private TunnelKeySafe $keys,
    ) {}

    /**
     * Starts the program and gives it to follow.
     *
     * @throws SecretServiceUnreachable
     * @throws SecretUnreadable
     */
    public function start(JournalTunnel $tunnel): RunningTunnel
    {
        $program = $this->programs->programOf($tunnel->provider);

        $environment = [
            ...self::withoutOwnSettings(),
            ...$program->environment($tunnel, $this->keys->open($tunnel)),
            'HOME' => self::FOLDER,
        ];

        $lines = new TunnelLineReader($program);

        $process = $this->processes->newPendingProcess()
            ->env($environment)
            ->path(self::FOLDER)
            ->forever()
            ->quietly()
            ->start($program->command($tunnel), $lines->take(...));

        return new RunningTunnel($process, $lines, $tunnel);
    }

    /**
     * Every setting of the journal's own process taken out, as its passwords are no business of a program from outside.
     *
     * @return array<string, false>
     */
    private static function withoutOwnSettings(): array
    {
        return array_fill_keys(array_keys([...getenv(), ...$_ENV]), false);
    }
}
