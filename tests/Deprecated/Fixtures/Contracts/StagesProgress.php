<?php

declare(strict_types=1);

namespace Tests\Fixtures\Contracts;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Bus\Contracts\TransactionResultListener;
use Generator;

/**
 * A transaction listener that answers with a public occurrence it has no row to raise on.
 */
final readonly class StagesProgress implements TransactionResultListener
{
    use InteractsWithBus;

    /**
     * @return Generator<int, AfterCommit, null, void>
     */
    public function handle(RecordRenamed $event): Generator
    {
        yield $this->afterCommit(new StreamedRenameNoticed(self::progressOf($event->name)));
    }

    /**
     * The label of the progress a rename of that name stages.
     */
    public static function progressOf(string $name): string
    {
        return "progress of {$name}";
    }
}
