<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverShapes;

use App\Deprecated\Support\Resolver\Attributes\Resolve;
use RuntimeException;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Deprecated\Support\Resolver\Attributes\Resolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\AuthenticatedActor;
use App\Support\Resolver\Scopes\ActorScope;

#[Scoped(NoteRecordResolver::OF_AUTHOR)]
#[Scoped(NoteRecord::class, new ActorScope('noteRecordId'))]

/**
 * A handler that breaks each injection and use rule once.
 */
final readonly class BrokenNoteHandler
{
    public function __construct(
        #[Lock]
        private NoteRecordResolver $noteResolver,
        #[Resolver]
        #[Scoped([AuthenticatedActor::class])]
        #[Bind]
        private NoteRecordResolver $notes,
        #[Resolve(Resolve::OPTIONAL), Bind]
        private NoteRecordResolver $absentNote,
        #[Lock]
        private string $title,
    ) {}

    public function handle(#[Bind] NoteRecordResolver $note, string $id): void
    {
        $this->notes->locked()->resolve();
        $this->absentNote->resolve()->getOrThrow(new RuntimeException());
        $this->noteResolver->exists();
        $note->resolve();
        NoteRecordResolver::withScope(fn () => $this->title);
        NoteRecordResolver::one(strtolower($id));
        $this->notes->withoutScope(NoteRecordResolver::class);
    }
}
