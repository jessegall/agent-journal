<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverShapes;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Scopes\AuthenticatedActor;

/**
 * A handler that injects its notes by shape, declares their scopes on the class, replaces them for one property and
 * reads them only by narrowing, resolving and asking.
 */
#[Scoped(NoteRecord::class, [AuthenticatedActor::class])]
final readonly class RightlyShapedNoteHandler
{
    public function __construct(
        #[Locked]
        private NoteRecordResolver & CollectionResolver $notes,
        #[Scoped]
        private NoteRecordResolver & CollectionResolver $everyNote,
    ) {}

    public function handle(): bool
    {
        $this->notes->removed()->resolve();

        return $this->notes->exists();
    }
}
