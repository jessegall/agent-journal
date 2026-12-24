<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Domain\Comments\Models\Comment;

/**
 * Reads which commented records an actor may not see, such as a chat it is not in.
 */
final readonly class HiddenRecordReader
{
    public function __construct(private RecordTypeRegistry $recordTypes) {}

    /**
     * The records with a comment on them that the actor may not see, each as its text.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function hiddenFrom(Actor $actor): array
    {
        $references = array_map(RecordReference::fromText(...), Comment::query()->distinct()->textsOf('record'));
        $hidden = $this->recordTypes->hiddenFrom($actor, $references);

        return array_map(static fn (RecordReference $record): string => $record->toText(), $hidden);
    }

    /**
     * Whether the actor may not see the record.
     */
    public function isHidden(Actor $actor, RecordReference $record): bool
    {
        return $this->recordTypes->hiddenFrom($actor, [$record]) !== [];
    }
}
