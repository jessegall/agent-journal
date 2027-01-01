<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Secrets\Contracts\SecretStorage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Erases the sealed token of an account that was deleted.
 */
#[Tries(3), Backoff(5)]
#[Queue('long'), Connection('long')]
final readonly class EraseAccountToken implements BusMessage, ShouldQueue
{
    public function __construct(public string $secretReference) {}

    /**
     * Erases the token.
     */
    public function handle(SecretStorage $secrets): void
    {
        $secrets->erase($this->secretReference);
    }
}
