<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Commands\UnlinkRecords;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Records\Commands\RemoveLinks\RemoveLinksCommand;
use App\Deprecated\Records\Concerns\LocksRecordPairs;
use App\Deprecated\Records\Concerns\RemovesLinks;
use App\Deprecated\Records\LinkTypeRegistry;
use Generator;
use App\Deprecated\Records\Commands\UnlinkRecords\UnlinkRecordsCommand;

/**
 * Removes the link between the two records, both locked, in either direction; the policy decided the actor may.
 *
 * @deprecated
 */
#[Atomic]
final readonly class UnlinkRecordsHandler implements CommandHandler
{
    use LocksRecordPairs;
    use RemovesLinks;

    public function __construct(private LinkTypeRegistry $linkTypes) {}

    /**
     * @return Generator<int, RemoveLinksCommand, mixed, void>
     */
    public function handle(UnlinkRecordsCommand $command): Generator
    {
        [$from, $to] = $this->lockedPair($command->records);

        yield new RemoveLinksCommand($this->linkIdsBetween($from, $to));
    }
}
