<?php

declare(strict_types=1);

namespace Domain\Integrations\Listeners;

use Domain\Integrations\Support\TransferSlotKeeper;
use Illuminate\Console\Events\CommandStarting;

/**
 * Frees every slot for a transfer when the web server starts, as the transfers that held them ended with the one before.
 */
final readonly class FreeSlotsAtStart
{
    /**
     * The command of the web server, which starts with the journal and runs as long as it does.
     */
    private const string WEB_SERVER = 'octane:frankenphp';

    public function __construct(private TransferSlotKeeper $slots) {}

    /**
     * Frees the slots when the command is that of the web server. It starts also while the cache cannot be reached; the
     * slots are lost by themselves then.
     */
    public function handle(CommandStarting $event): void
    {
        if ($event->command === self::WEB_SERVER) {
            rescue(fn () => $this->slots->clear());
        }
    }
}
