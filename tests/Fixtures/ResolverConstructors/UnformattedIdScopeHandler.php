<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverConstructors;

use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\IdListScope;
use Illuminate\Database\Eloquent\Collection;
use Tests\Fixtures\ResolverShapes\NoteRecord;
use Tests\Fixtures\ResolverShapes\NoteRecordResolver;

// ----------[ Scopes ]----------

#[Scoped(NoteRecord::class, new IdListScope('noteIds'))]

/**
 * A handler that keeps its records by a list of ids through a scope, where a bind says it shorter.
 */
final readonly class UnformattedIdScopeHandler
{
    /**
     * @param  NoteRecordResolver<Collection<int, NoteRecord>>  $notes
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock]
        private NoteRecordResolver $notes,

    ) {}

    public function handle(): int
    {
        return $this->notes->resolve()->count();
    }
}
