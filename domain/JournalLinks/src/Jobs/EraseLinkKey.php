<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Secrets\Contracts\SecretStorage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Erases the sealed key of a link nothing goes over any more.
 */
#[Tries(3), Backoff(5)]
#[Queue('long'), Connection('long')]
final readonly class EraseLinkKey implements BusMessage, ShouldQueue
{
    public function __construct(public string $keyReference) {}

    /**
     * Erases the key.
     */
    public function handle(SecretStorage $secrets): void
    {
        $secrets->erase($this->keyReference);
    }
}
