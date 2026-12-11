<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverShapes;

use App\Deprecated\Actors\ActorReference;
use Illuminate\Database\Eloquent\Builder;
use App\Deprecated\Support\Resolver\ModelResolver;

/**
 * A model resolver that breaks each definition rule once, beside a rightly shaped narrowing.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NoteRecord>
 */
abstract class NoteRecordResolver extends ModelResolver
{
    use NoteRecordResolverScopes;

    public static function modelClass(): string
    {
        return NoteRecord::class;
    }

    public function removed(): static
    {
        return $this;
    }

    public static function ownedBy(ActorReference $owner): static
    {
        return static::locking();
    }

    public function titled(string $title): static
    {
        return $this;
    }

    public static function lockedForEditing(): static
    {
        return static::locking();
    }

    public function restrictToOwner(): static
    {
        return $this;
    }

    /**
     * @return Builder<NoteRecord>
     */
    public function noteQuery(): Builder
    {
        return NoteRecord::query();
    }
}
