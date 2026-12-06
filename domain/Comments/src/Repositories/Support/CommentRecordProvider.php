<?php

declare(strict_types=1);

namespace Domain\Comments\Repositories\Support;

use App\Records\Contracts\RecordProvider;
use App\Records\Contracts\RecordRepository;
use App\Records\Exceptions\RecordUnavailable;
use App\Records\Pages\Data\RecordCard;
use App\Support\Data\RecordIdentity;
use Domain\Comments\Models\Comment;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;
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

    public function __construct(private RecordRepository $records) {}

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
        $comment = Comment::query()->whereKey($record->id)->firstOr(
            RecordUnavailable::throwing()->forActor($record),
        );

        $this->records->requireReadable($comment->target);

        return $comment;
    }

    public function requireWritable(RecordIdentity $record): Comment
    {
        throw RecordUnavailable::forActor($record);
    }

    public function visibleCards(array $records): array
    {
        $targets = Comment::query()->whereKey(
            array_map(fn (RecordIdentity $record) => $record->id, $records),
        )->get(['id', 'target_type', 'target_id']);

        $visibleTargets = $this->visibleTargets($targets);

        $shown = $targets->filter(
            fn (Comment $comment) => isset($visibleTargets[$comment->target_type.' '.$comment->target_id]),
        )->pluck('id')->all();

        $comments = Comment::query()
            ->whereKey($shown)
            ->withAnchor()
            ->get()
            ->keyBy('id');

        $cards = [];

        foreach ($records as $record) {
            $comment = $comments->get($record->id);

            if ($comment instanceof Comment) {
                $cards[] = self::cardOf($comment, $visibleTargets[$comment->target_type.' '.$comment->target_id]);
            }
        }

        return $cards;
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
}
