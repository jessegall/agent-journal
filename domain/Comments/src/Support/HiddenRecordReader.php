<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads whether an actor may see a record, such as a chat it is not in.
 */
#[Scoped]
final readonly class HiddenRecordReader
{
    public function __construct(private RecordTypeRegistry $recordTypes, private CurrentActor $current) {}

    /**
     * Whether only viewers of the record may see it and the actor is none.
     */
    public function isClosed(Actor $actor, RecordReference $record): bool
    {
        return $this->recordTypes->closedTo($actor, [$record]) !== [];
    }

    /**
     * The references without those closed to whoever acts now; without one who acts, without any only viewers may see.
     *
     * @param  list<RecordReference>  $references
     * @return list<RecordReference>
     */
    public function openAmong(array $references): array
    {
        $types = $this->recordTypes->viewerOnlyTypes();

        $closed = $this->current->acting()
            ->map(fn (Actor $actor): array => $this->recordTypes->closedTo($actor, $references))
            ->getOrCall(self::ofTypes($references, $types, ...));

        $closedTexts = array_map(static fn (RecordReference $record): string => $record->toText(), $closed);

        return array_values(array_filter(
            $references,
            static fn (RecordReference $record): bool => ! in_array($record->toText(), $closedTexts, true),
        ));
    }

    /**
     * Whether the actor may not see the record.
     */
    public function isHidden(Actor $actor, RecordReference $record): bool
    {
        return $this->recordTypes->hiddenFrom($actor, [$record]) !== [];
    }

    /**
     * The references to records of one of the types.
     *
     * @param  list<RecordReference>  $references
     * @param  list<string>  $types
     * @return list<RecordReference>
     */
    private static function ofTypes(array $references, array $types): array
    {
        return array_values(array_filter(
            $references,
            static fn (RecordReference $record): bool => in_array($record->type, $types, true),
        ));
    }
}
