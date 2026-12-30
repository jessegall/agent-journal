<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use Domain\Comments\Models\Comment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query;

/**
 * Keeps the comments a viewer may see, decided by the query itself over every comment.
 */
final readonly class ShownCommentFilter
{
    public function __construct(
        private RecordTypeRegistry $records,
        private JournalOwners $owners,
        private ActorUserReader $users,
    ) {}

    /**
     * Keeps the comments on a record the viewer may see, and those of its user and the agents of that user. An owner of
     * the journal sees them all. On a record only its viewers may see, nothing but seeing the record counts.
     *
     * @param  Builder<Comment>  $comments
     * @param  Actor  $viewer
     * @return void
     */
    public function limit(Builder $comments, Actor $viewer): void
    {
        $viewerOnly = $this->records->viewerOnlyTypes();

        $this->keepSeen($comments, $viewer, $viewerOnly);

        if ($this->owners->includes($viewer)) {
            return;
        }

        // A comment takes no comments, and asking which comments are seen would ask this again without end.
        $private = array_values(array_diff($this->records->privateTypes(), $viewerOnly, [
            new Comment()->getMorphClass(),
        ]));

        if ($private === []) {
            return;
        }

        $actorIds = $this->users->idsBeside($viewer);

        $comments->where($this->ownOrSeen(?, $viewer, $private, $actorIds));
    }

    /**
     * Keeps the comments that are on no record of the types, or on one of them the viewer may see.
     *
     * @param  Builder<Comment>  $comments
     * @param  Actor  $viewer
     * @param  list<string>  $types
     */
    private function keepSeen(Builder $comments, Actor $viewer, array $types): void
    {
        foreach ($types as $type) {
            $shown = $this->namesShownTo($type, $viewer);

            $comments->where(self::offTypeOrShown(?, $type, $shown));
        }
    }

    /**
     * A find of the records of the type the viewer may see, each named as a comment names its record.
     */
    private function namesShownTo(string $type, Actor $viewer): Query\Builder
    {
        $records = $this->records->queryShownTo($this->records->classOf($type), $viewer);

        /**
         * @var literal-string $key
         */
        $key = $records->getModel()->getQualifiedKeyName();

        return $records->select([])->selectRaw("?::text || {$key}", ["{$type}:"])->toBase();
    }

    /**
     * Keeps the comments of the actors beside the viewer and those on what the viewer may see.
     *
     * @param  Builder<Comment>  $either
     * @param  Actor  $viewer
     * @param  list<string>  $private
     * @param  array<array-key, string>  $actorIds
     */
    private function ownOrSeen(Builder $either, Actor $viewer, array $private, array $actorIds): void
    {
        $either->whereIn('actor_id', $actorIds)->orWhere($this->keepSeen(?, $viewer, $private));
    }

    /**
     * Keeps the comments on no record of the type, or on one of those shown.
     *
     * @param  Builder<Comment>  $either
     * @param  string  $type
     * @param  Query\Builder  $shown
     */
    private static function offTypeOrShown(Builder $either, string $type, Query\Builder $shown): void
    {
        $either->whereNot(self::onType(?, $type))->orWhereIn('record', $shown);
    }

    /**
     * Keeps the comments on records of the type.
     *
     * @param  Builder<Comment>  $comments
     * @param  string  $type
     */
    private static function onType(Builder $comments, string $type): void
    {
        $comments->onTypes([$type]);
    }
}
