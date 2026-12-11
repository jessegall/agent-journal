<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverShapes;

use App\Deprecated\Support\Resolver\Attributes\Resolve;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\AuthenticatedActor;
use Illuminate\Support\Collection;

/**
 * A handler that names what its notes resolve as, declares their scopes on the class, replaces them for one property and
 * reads them only by narrowing, resolving and asking.
 */
#[Scoped(NoteRecord::class, [AuthenticatedActor::class])]
final readonly class RightlyShapedNoteHandler
{
    /**
     * @param  NoteRecordResolver<Collection<int, NoteRecord>>  $notes
     * @param  NoteRecordResolver<Collection<int, NoteRecord>>  $everyNote
     */
    public function __construct(
        #[Lock]
        #[Resolve(Resolve::COLLECTION)]
        private NoteRecordResolver $notes,
        #[Scoped]
        #[Resolve(Resolve::COLLECTION)]
        private NoteRecordResolver $everyNote,
    ) {}

    public function handle(): bool
    {
        $this->notes->removed()->resolve();
        $this->notes->withTitle('groceries')->resolve();
        NoteRecordResolver::one('note-1')->resolve();

        return $this->notes->exists();
    }
}
