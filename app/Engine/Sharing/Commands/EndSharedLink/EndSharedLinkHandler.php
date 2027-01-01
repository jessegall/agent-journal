<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\EndSharedLink;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Data\SharedLinkEndData;
use App\Engine\Records\Enums\SharedLinkEndReason;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Sharing\Jobs\EraseShareSecret;
use App\Engine\Sharing\SharedRecordReader;
use Generator;

#[Handles(EndSharedLinkCommand::class)]
final readonly class EndSharedLinkHandler extends CommandHandler
{
    public function __construct(private SharedRecordReader $records) {}

    /**
     * Ends the link for a person who may change the record, and leaves a newer one alone. Asked again it succeeds. No
     * secret is needed for it.
     *
     * @param  EndSharedLinkCommand  $command
     * @param  Actor  $actor
     * @return Generator<mixed, EraseShareSecret, mixed, SharedLinkEndData>
     */
    public function handle(EndSharedLinkCommand $command, Actor $actor): Generator
    {
        $this->records->read($actor, $command->record);

        $shown = SharedLink::query()->forRecords($command->record->type, [$command->record->id])->option();
        $ended = SharedLink::end($command->record, $command->generation, SharedLinkEndReason::Ended);

        foreach ($shown as $link) {
            foreach ($link->key_reference as $reference) {
                if ($ended) {
                    yield new EraseShareSecret($link->id, $reference);
                }
            }
        }

        $now = SharedLink::query()->forRecords($command->record->type, [$command->record->id])->option();

        return SharedLinkEndData::from([
            'isEnded' => $now->filter(static fn (SharedLink $link): bool => $link->key_digest->isDefined())->isEmpty(),
            'generation' => $now->map(static fn (SharedLink $link): int => $link->generation)->getOrElse(0),
        ]);
    }
}
