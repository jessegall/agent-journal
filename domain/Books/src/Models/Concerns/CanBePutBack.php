<?php

declare(strict_types=1);

namespace Domain\Books\Models\Concerns;

use App\Engine\Actors\Contracts\Actor;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * A part of a book that is kept when somebody deletes it, with who did and when, so it can be put back as it was. No query
 * finds it meanwhile, but one with deleted parts too.
 */
trait CanBePutBack
{
    /**
     * The name of the scope that leaves out what is deleted.
     */
    private const string KEPT = 'kept';

    /**
     * Leaves what is deleted out of every query.
     */
    protected static function bootCanBePutBack(): void
    {
        static::addGlobalScope(self::KEPT, static function (Builder $query): void {
            $query->whereNull($query->qualifyColumn('deleted_at'));
        });
    }

    /**
     * Keeps who deletes it now.
     */
    private function markDeleted(Actor $actor): void
    {
        $this->deleted_at = now();
        $this->deleter_id = $actor->actorId();

        $this->save();
    }

    /**
     * Forgets that it was deleted.
     */
    private function clearDeletion(): void
    {
        $this->deleted_at->clear();
        $this->deleter_id->clear();

        $this->save();
    }

    /**
     * Finds what is deleted too.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withDeleted(Builder $query): void
    {
        $query->withoutGlobalScope(self::KEPT);
    }

    /**
     * Finds only what is deleted, the last deleted first.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function onlyDeleted(Builder $query): void
    {
        $query->withoutGlobalScope(self::KEPT)->whereNotNull('deleted_at')->orderByDesc('deleted_at')->orderByDesc('id');
    }
}
