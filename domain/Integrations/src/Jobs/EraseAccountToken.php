<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Secrets\Contracts\SecretStorage;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Erases the sealed token of an account that was deleted.
 */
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
