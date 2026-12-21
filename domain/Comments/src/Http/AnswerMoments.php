<?php

declare(strict_types=1);

namespace Domain\Comments\Http;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Data\ListPageItemData;
use App\Http\Moments\Contracts\RecordMoments;
use App\Http\Pages\Contracts\ListedRecord;
use Domain\Comments\Data\CommentMomentData;
use Domain\Comments\Models\Comment;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * The answers to comments, shown in the conversation where they were given.
 */
final readonly class AnswerMoments implements RecordMoments
{
    public function __construct(private RecordTypeRegistry $types, private ActorNameReader $names) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function model(): string
    {
        return Comment::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function momentsOf(array $recordIds): array
    {
        $answers = Comment::query()->with('parentComment')->findMany($recordIds)->whereNotNull('parentComment');
        $names = $this->names->namesOfOwners($answers->pluck('parentComment'));
        $records = $this->recordsOf($answers);
        $moments = [];

        foreach ($answers->whereIn('record', array_keys($records)) as $answer) {
            $asked = $answer->parentComment;
            $writerName = $names[$asked->actor_id];

            $moments[$answer->id] = CommentMomentData::ofAnswer($answer, $asked, $writerName, $records[$answer->record]);
        }

        return $moments;
    }

    /**
     * The records the comments are on, as their lists show them, by their reference.
     *
     * @param  Collection<int, Comment>  $comments
     * @return array<string, ListPageItemData>
     */
    private function recordsOf(Collection $comments): array
    {
        $references = $comments->pluck('record')->unique()->map(RecordReference::fromText(...))->values()->all();
        $items = [];

        foreach ($this->types->findRecords($references) as $record) {
            if ($record instanceof ListedRecord) {
                $items[RecordReference::of($record)->toText()] = $record->toListItem();
            }
        }

        return $items;
    }
}
