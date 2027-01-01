<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\SweepSharedLinks;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Enums\SharedLinkEndReason;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Records\RecordReference;
use App\Engine\Sharing\Jobs\EraseShareSecret;
use Generator;

#[Handles(SweepSharedLinksCommand::class)]
final readonly class SweepSharedLinksHandler extends CommandHandler
{
    /**
     * The most open links one round reads, far above the most a journal has open.
     */
    private const int OPEN_LIMIT = 500;

    private const int ERASE_LIMIT = 100;

    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * Ends the expired links and those whose record a bulk or cascading delete took, erases the keys of ended ones and
     * deletes the copies nothing shows.
     *
     * @param  SweepSharedLinksCommand  $command
     * @return Generator<int, EraseShareSecret>
     */
    public function handle(SweepSharedLinksCommand $command): Generator
    {
        SharedLink::endAll(SharedLink::query()->expired(), SharedLinkEndReason::Expired);

        $this->closeOrphans();

        foreach (SharedLink::query()->endedWithSecret()->limit(self::ERASE_LIMIT)->get() as $link) {
            foreach ($link->key_reference as $reference) {
                yield new EraseShareSecret($link->id, $reference, tries: 1);
            }
        }

        SharedCopy::dropUnshown();
    }

    /**
     * Closes the open links of records that are gone, each type read at once. A type no running domain offers is left
     * to the switch that took it away, as the lease opens none of its links.
     */
    private function closeOrphans(): void
    {
        $open = SharedLink::query()->open()->limit(self::OPEN_LIMIT)->get(['id', 'record_type', 'record_id']);

        foreach ($open->groupBy('record_type') as $type => $links) {
            foreach ($this->records->findClassOf($type) as $class) {
                $ids = $links->pluck('record_id')->values()->all();
                $there = $class::query()->whereKey($ids)->limit(self::OPEN_LIMIT)->textsOf('id');

                foreach (array_diff($ids, $there) as $gone) {
                    SharedLink::closeRecord(new RecordReference($type, $gone));
                }
            }
        }
    }
}
