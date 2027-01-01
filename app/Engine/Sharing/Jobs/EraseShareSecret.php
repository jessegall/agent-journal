<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Sharing\Commands\ForgetShareSecret\ForgetShareSecretCommand;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Erases the sealed key of a link that no longer uses it; tried again while the credentials container is away.
 */
#[Queue('long'), Connection('long')]
final class EraseShareSecret implements BusMessage, ShouldQueue
{
    /**
     * The seconds between two tries.
     */
    public int $backoff = 60;

    /**
     * @param  string  $linkId
     * @param  string  $secretReference
     * @param  int  $tries  how often it is tried before the next sweep takes it up again
     */
    public function __construct(
        public readonly string $linkId,
        public readonly string $secretReference,
        public int $tries = 20,
    ) {}

    /**
     * Erases the key, and only then lets the link forget where it was.
     */
    public function handle(SecretStorage $secrets, CommandBus $commands): void
    {
        $secrets->erase($this->secretReference);

        $commands->dispatch(new ForgetShareSecretCommand($this->linkId, $this->secretReference));
    }
}
