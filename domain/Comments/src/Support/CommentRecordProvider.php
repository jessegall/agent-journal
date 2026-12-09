<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Models\Support\JournalBuilder;
use App\Records\Contracts\RecordProvider;
use App\Records\Contracts\RecordRegistry;
use App\Records\Exceptions\RecordUnavailable;
use App\Records\Pages\Data\RecordCard;
use App\Support\Data\RecordIdentity;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\CommentResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Comments as linkable records, readable when their record is: a batch of cards reads the targets in one query,
 * authorizes each once through its own provider, and reads text only where the caller may read. A missing comment and a
 * hidden one look the same.
 */
#[Scoped]
final readonly class CommentRecordProvider implements RecordProvider
{
    private const int EXCERPT_CHARACTERS = 120;

    public function __construct(

        private RecordRegistry $records,

    ) {}

    public function referenceWord(): string
    {
        return 'comment';
    }

    public function identityOf(int $number): RecordIdentity
    {
        throw RecordUnavailable::numbered($this->referenceWord(), $number);
    }

    public function card(RecordIdentity $record): RecordCard
    {
        return $this->visibleCards([$record])[0] ?? throw RecordUnavailable::forActor($record);
    }

    public function requireReadable(RecordIdentity $record): Comment
    {
        $unavailable = RecordUnavailable::forActor($record);
        $found = CommentResolver::option($record->id)->resolve();
        $comment = $found->getOrThrow($unavailable);

        $this->records->requireReadable($comment->target);

        return $comment;
    }

    public function requireWritable(RecordIdentity $record): Comment
    {
        throw RecordUnavailable::forActor($record);
    }

    public function visibleCards(array $records): array
    {
        $ids = array_map(fn (RecordIdentity $record) => $record->id, $records);
        $targets = CommentResolver::withScope(static fn (JournalBuilder $query) => self::amongIds($query, $ids))
            ->many()
            ->resolve();

        $visibleTargets = $this->visibleTargets($targets);
        $comments = $this->shownCommentsOf($targets, $visibleTargets);

        return $this->cardsInRequestOrder($records, $comments, $visibleTargets);
    }

    /**
     * The comments on targets the viewer sees, with their anchors, keyed by id.
     *
     * @param  Collection<int, Comment>  $targets
     * @param  array<string, RecordCard>  $visibleTargets
     * @return Collection<string, Comment>
     */
    private function shownCommentsOf(Collection $targets, array $visibleTargets): Collection
    {
        $shownComments = $targets->filter(
            fn (Comment $comment) => isset($visibleTargets[$comment->target_type.' '.$comment->target_id]),
        );

        $anchored = EloquentCollection::make($shownComments->all())->load('anchor');

        return $anchored->keyBy('id');
    }

    /**
     * @param  Collection<int, Comment>  $targets
     * @return array<string, RecordCard>
     */
    private function visibleTargets(Collection $targets): array
    {
        $visibleTargets = [];

        $targetRecords = $targets
            ->map(fn (Comment $comment) => $comment->target)
            ->unique(fn (RecordIdentity $target) => $target->type.' '.$target->id)
            ->all();

        $identities = array_values($targetRecords);

        foreach ($this->records->visibleCards($identities) as $card) {
            $visibleTargets["{$card->type} {$card->id}"] = $card;
        }

        return $visibleTargets;
    }

    private static function cardOf(Comment $comment, RecordCard $target): RecordCard
    {
        $commentResource = $comment->asResource();

        return RecordCard::from([
            'type' => Comment::linkType(),
            'id' => $commentResource->id,
            'number' => '',
            'label' => "comment on {$target->label}",
            'title' => "{$commentResource->authorType} {$commentResource->authorId} · {$comment->location_label}",
            'abstract' => Str::limit($commentResource->body, self::EXCERPT_CHARACTERS),
            'route' => $target->route,
        ]);
    }

    /**
     * @param  list<RecordIdentity>  $records
     * @param  Collection<string, Comment>  $comments
     * @param  array<string, RecordCard>  $visibleTargets
     * @return list<RecordCard>
     */
    private function cardsInRequestOrder(array $records, Collection $comments, array $visibleTargets): array
    {
        $cards = [];

        foreach ($records as $record) {
            $comment = $comments->get($record->id);

            if (self::isComment($comment)) {
                $cards[] = self::cardOf($comment, $visibleTargets[$comment->target_type.' '.$comment->target_id]);
            }
        }

        return $cards;
    }

    /**
     * @phpstan-assert-if-true Comment $record
     */
    private static function isComment(mixed $record): bool
    {
        return $record instanceof Comment;
    }

    /**
     * The comments of these ids that exist; an id with no comment is left out.
     *
     * @param  JournalBuilder<Comment>  $query
     * @param  list<string>  $ids
     * @return JournalBuilder<Comment>
     */
    private static function amongIds(JournalBuilder $query, array $ids): JournalBuilder
    {
        return $query->withId(...$ids);
    }
}
