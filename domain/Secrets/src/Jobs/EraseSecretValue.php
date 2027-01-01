<?php

declare(strict_types=1);

namespace Domain\Secrets\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Secrets\Contracts\SecretStorage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Erases the sealed value of a secret that was replaced or deleted; tried again while the credentials container is away.
 */
#[Queue('long'), Connection('long')]
final class EraseSecretValue implements BusMessage, ShouldQueue
{
    /**
     * How often it is tried before it is given up.
     */
    public int $tries = 20;

    /**
     * The seconds between two tries.
     */
    public int $backoff = 60;

    public function __construct(public readonly string $reference) {}

    /**
     * Erases the value.
     */
    public function handle(SecretStorage $secrets): void
    {
        $secrets->erase($this->reference);
    }
}
