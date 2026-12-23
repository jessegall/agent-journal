<?php

declare(strict_types=1);

namespace Tests\Engine\Queue\Fixtures;

use App\Engine\Bus\Contracts\BusMessage;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Counts the books of one collection, queued once at a time for a collection.
 */
final class CollectionCount implements BusMessage, ShouldBeUnique, ShouldQueue
{
    use Dispatchable;

    public string $connection = 'long';

    public int $uniqueFor = 300;

    public function __construct(public readonly string $collection) {}

    public function uniqueId(): string
    {
        return $this->collection;
    }

    public function handle(): void {}
}
