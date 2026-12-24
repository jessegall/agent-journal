<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\UpdateTunnelAccess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Jobs\EraseLinkKey;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\TunnelKeySafe;
use Generator;

#[Handles(UpdateTunnelAccessCommand::class)]
final readonly class UpdateTunnelAccessHandler extends CommandHandler
{
    public function __construct(private TunnelKeySafe $keys) {}

    /**
     * Keeps what was given, and erases the key that was there before a new one.
     *
     * @param  UpdateTunnelAccessCommand  $command
     * @return Generator<mixed, EraseLinkKey, mixed, JournalTunnel>
     */
    public function handle(UpdateTunnelAccessCommand $command): Generator
    {
        $tunnel = JournalTunnel::of($command->provider);

        foreach ($command->data->serverName() as $server) {
            $tunnel->moveTo($server);
        }

        foreach ($command->data->key as $key) {
            $replaced = $tunnel->key_reference;

            $tunnel->useKey($this->keys->seal($tunnel, $key));

            foreach ($replaced as $reference) {
                yield new EraseLinkKey($reference);
            }
        }

        return $tunnel;
    }
}
