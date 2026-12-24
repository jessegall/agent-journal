<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Options\Option;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Models\JournalTunnel;
use SensitiveParameter;

/**
 * The program of a service that opens a tunnel: how it is started, and what the lines it prints mean.
 */
interface TunnelClient
{
    /**
     * The command that opens the tunnel to the door. It never holds the key, as every program on the machine can read
     * it.
     *
     * @param  JournalTunnel  $tunnel
     * @return list<string>
     */
    public function command(JournalTunnel $tunnel): array;

    /**
     * What the program gets in its environment, the key included.
     *
     * @param  JournalTunnel  $tunnel
     * @param  string  $key
     * @return array<string, string>
     */
    public function environment(JournalTunnel $tunnel, #[SensitiveParameter] string $key): array;

    /**
     * What a line it printed says of the tunnel; none for a line that says nothing of it.
     *
     * @param  string  $line
     * @return Option<TunnelReading>
     */
    public function read(#[SensitiveParameter] string $line): Option;
}
