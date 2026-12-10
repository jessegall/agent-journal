<?php

declare(strict_types=1);

namespace App\Records\Commands\UnlinkRecords;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Records\Commands\RemoveLinks\RemoveLinksCommand;
use App\Records\Concerns\LocksRecordPairs;
use App\Records\Concerns\RemovesLinks;
use App\Records\LinkTypeRegistry;
use Generator;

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
