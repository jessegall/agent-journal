<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandedReads;

use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A mark a writer writes once per occurrence.
 */
final class Mark extends Model
{
    /**
     * Creates the mark of one occurrence once: the mark written for that occurrence before comes back as it was.
     *
     * @param  MarkWrite  $write
     * @param  Option<self>  $written  the mark written for the occurrence before; none for a new one
     * @return self
     */
    public static function recordOnce(MarkWrite $write, Option $written): self
    {
        foreach ($written as $found) {
            return $found;
        }

        $mark = new self();

        $mark->occurrence = $write->occurrence;

        $mark->save();

        return $mark;
    }

    /**
     * Creates a mark under the mark the command names.
     */
    public static function recordUnder(self $parent, MarkWrite $write): self
    {
        $mark = new self();

        $mark->parent_id = $parent->id;
        $mark->occurrence = $write->occurrence;

        $mark->save();

        return $mark;
    }

    /**
     * Follows the mark written before it for the same occurrence.
     *
     * @param  Option<self>  $previous
     */
    public function follow(Option $previous): void
    {
        foreach ($previous as $found) {
            $this->previous_id = $found->id;
        }

        $this->save();
    }

    /**
     * Skips to the newest mark written since.
     *
     * @param  Option<self>  $newer
     */
    public function skipTo(Option $newer): void
    {
        foreach ($newer as $found) {
            $this->next_id = $found->id;
        }

        $this->save();
    }

    /**
     * Limits the marks to those of the occurrence.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withOccurrence(Builder $query, string $occurrence): void
    {
        $query->where('occurrence', $occurrence);
    }

    /**
     * Limits the marks to those written since the time.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newerThan(Builder $query, string $since): void
    {
        $query->where('created_at', '>', $since);
    }

    /**
     * Orders the marks newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest();
    }
}
