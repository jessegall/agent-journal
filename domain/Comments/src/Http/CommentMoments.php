<?php

declare(strict_types=1);

namespace Domain\Comments\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Support\RecordNumberWriter;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordMoments;
use Domain\Comments\Data\CommentMomentData;
use Domain\Comments\Data\PanelCommentData;
use Domain\Comments\Events\CommentEvent;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\CommentAccess;
use Domain\Comments\Support\HiddenRecordReader;
use Illuminate\Support\Collection;
use Override;

/**
 * The talks of comments that came up in a conversation.
 */
#[ReloadSignal(CommentEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class CommentMoments implements RecordMoments
{
    public function __construct(
        private RecordTypeRegistry $types,
        private ActorNameReader $names,
        private CurrentActor $current,
        private CommentAccess $access,
        private UserReader $users,
        private RecordNumberWriter $numbers,
        private HiddenRecordReader $hidden,
    ) {}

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
        $comments = Comment::query()->inTalksOf($recordIds)->oldestNumberFirst()->inParts()->collect();
        $talks = $this->talksOf($comments);
        $writerIds = $comments->pluck('actor_id')->unique()->values()->all();
        $users = array_map(static fn (Actor $user): string => $user->actorId(), $this->users->among($writerIds));
        $names = $this->names->namesOfOwnersOrGone($comments);
        $texts = $this->numbers->textsOf($comments->pluck('text', 'id')->all());
        $records = $this->recordsOf($comments);
        $repliable = $this->repliableAmong(array_column($talks, 0));
        $moments = [];

        foreach (array_intersect_key($talks, array_flip($recordIds)) as $shownId => $talk) {
            $start = $talk[0];
            $replies = array_slice($talk, 1);
            $isUser = in_array($start->actor_id, $users, true);
            $isShown = isset($records[$start->record]) && ($isUser || $replies !== []);

            if (! $isShown) {
                continue;
            }

            $comment = PanelCommentData::ofComment($start, $names[$start->actor_id], $texts[$start->id]);
            $shown = isset($repliable[$start->id]) ? $comment : $comment->withoutReplying();

            $answers = array_map(static fn (Comment $one): PanelCommentData => PanelCommentData::ofComment(
                $one,
                $names[$one->actor_id],
                $texts[$one->id],
            ), $replies);

            $moments[$shownId] = CommentMomentData::of($start, $records[$start->record], $shown, $isUser, $answers);
        }

        return $moments;
    }

    /**
     * The talk each comment stands in, by the id of the comment: the one that starts it first, then the oldest.
     *
     * @param  Collection<int, Comment>  $comments  whole talks, the oldest comment first
     * @return array<string, non-empty-list<Comment>>
     */
    private function talksOf(Collection $comments): array
    {
        $startIds = [];
        $talks = [];

        foreach ($comments as $comment) {
            $startId = $comment->startIdAmong($startIds);

            $startIds[$comment->id] = $startId;

            $talks[$startId][] = $comment;
        }

        return array_map(static fn (string $startId): array => $talks[$startId], $startIds);
    }

    /**
     * The starts of talks the viewer may reply to, by their id.
     *
     * @param  list<Comment>  $starts
     * @return array<string, true>
     */
    private function repliableAmong(array $starts): array
    {
        $viewer = $this->current->actor();
        $repliable = [];

        foreach (array_column($starts, null, 'id') as $id => $start) {
            if ($start->message_id->isEmpty() || $this->access->mayWriteIn($viewer, $start->record)) {
                $repliable[$id] = true;
            }
        }

        return $repliable;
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

        foreach ($this->types->findRecords($this->hidden->openAmong($references)) as $record) {
            if ($record instanceof ListedRecord) {
                $items[RecordReference::of($record)->toText()] = $record->toListItem();
            }
        }

        return $items;
    }
}
