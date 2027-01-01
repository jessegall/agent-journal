<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\KeepSharedCopy;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\Shareable;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\SharedPage;
use App\Engine\Sharing\ReaderRules;
use App\Engine\Sharing\SharedRecordReader;

#[Handles(KeepSharedCopyCommand::class)]
final readonly class KeepSharedCopyHandler extends CommandHandler
{
    public function __construct(private SharedRecordReader $records, private ReaderRules $rules) {}

    /**
     * Keeps the copy for a signed-in person who may change the record, unless it changed meanwhile, and gives the ids of
     * the reviews it replaces.
     *
     * @param  KeepSharedCopyCommand  $command
     * @param  Actor  $actor
     * @return list<string>
     */
    public function handle(KeepSharedCopyCommand $command, Actor $actor): array
    {
        $page = $command->page;
        $record = $this->records->read($actor, $page->record);
        $replaced = SharedCopy::dropReviews($page->record, $actor);

        SharedCopy::create($actor, $page, $this->rules->number(), $this->fingerprintOf($record));

        return $replaced;
    }

    /**
     * The fingerprint of the texts the record shares now; none when it shares none.
     *
     * @param  RootModel  $record
     * @return Option<string>
     */
    private function fingerprintOf(RootModel $record): Option
    {
        $shared = $record instanceof Shareable ? $record->sharedPage() : new None();

        return $shared->map(static fn (SharedPage $page): string => $page->fingerprint());
    }
}
