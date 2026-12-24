<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Secrets\Contracts\SecretStorage;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Erases the sealed key of a link nothing goes over any more.
 */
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
