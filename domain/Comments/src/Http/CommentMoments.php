<?php

declare(strict_types=1);

namespace Domain\Comments\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Support\RecordNumberWriter;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordMoments;
use Domain\Comments\Data\CommentExcerptData;
use Domain\Comments\Data\CommentMomentData;
use Domain\Comments\Events\CommentEvent;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\HiddenRecordReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

/**
 * The comments users sent to agents, and the answers agents gave in a conversation.
 */
#[ReloadSignal(CommentEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class CommentMoments implements RecordMoments
{
    public function __construct(
        private RecordTypeRegistry $types,
        private ActorNameReader $names,
        private AgentsApi $agents,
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
        $comments = Comment::query()->findMany($recordIds)->load('parentComment');
        $writerIds = $comments->pluck('actor_id')->unique()->values()->all();
        $users = array_map(static fn (Actor $user): string => $user->actorId(), $this->users->among($writerIds));
        $userComments = $comments->whereIn('actor_id', $users);

        $this->loadAgentReplies($userComments);

        $parents = $comments->pluck('parentComment')->filter();
        $replies = $userComments->pluck('replies')->collapse();
        $shownComments = $comments->concat($parents)->concat($replies);
        $names = $this->names->namesOfOwnersOrGone($shownComments);
        $texts = $this->numbers->textsOf($shownComments->pluck('text', 'id')->all());
        $records = $this->recordsOf($comments);
        $moments = [];

        foreach ($comments->whereIn('record', array_keys($records)) as $shown) {
            $isUser = in_array($shown->actor_id, $users, true);
            $comment = $isUser ? $shown : $shown->parentComment;

            if ($comment === null) {
                continue;
            }

            $question = CommentExcerptData::of($comment, $names[$comment->actor_id], $texts[$comment->id]);
            $reply = $isUser ? $shown->replies->first() : $shown;

            $answer = Option::fromValue($reply)->map(
                static fn (Comment $one): CommentExcerptData => CommentExcerptData::of(
                    $one,
                    $names[$one->actor_id],
                    $texts[$one->id],
                ),
            );

            $moments[$shown->id] = CommentMomentData::of(
                $shown,
                $records[$shown->record],
                $question,
                $comment->is_resolved,
                $answer,
            );
        }

        return $moments;
    }

    /**
     * Loads the newest direct reply by an agent for each comment that has one.
     *
     * @param  Collection<int, Comment>  $comments
     * @return void
     */
    private function loadAgentReplies(Collection $comments): void
    {
        if ($comments->isEmpty()) {
            return;
        }

        $replies = Comment::query()->replyingTo($comments);
        $writerIds = $replies->distinct()->pluck('actor_id')->map(strval(...))->values()->all();
        $filters = AgentFilters::forActors($writerIds);
        $agentIds = $this->agents->findMany($filters, new ActorIds());

        $comments->load([
            'replies' => static fn (HasMany $replies) => $replies->whereIn('actor_id', $agentIds)
                ->latest('number')
                ->limit(1),
        ]);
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
