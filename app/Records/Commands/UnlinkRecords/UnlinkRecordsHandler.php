<?php

declare(strict_types=1);

namespace App\Records\Commands\UnlinkRecords;

use App\Bus\Contracts\CommandHandler;
use App\Records\Concerns\LocksRecordPairs;
use App\Records\Concerns\RemovesLinks;
use App\Records\LinkTypeRegistry;

/**
 * Removes the link between the two records, both locked, in either direction; the policy decided the actor may.
 */
final readonly class UnlinkRecordsHandler implements CommandHandler
{
    use LocksRecordPairs;
    use RemovesLinks;

    public function __construct(private LinkTypeRegistry $linkTypes) {}

    public function handle(UnlinkRecordsCommand $command): void
    {
        [$from, $to] = $this->lockedPair($command->records);

        $this->removeLinksBetween($from, $to);
    }
}
