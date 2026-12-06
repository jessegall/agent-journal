<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverShapes;

use RuntimeException;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\AuthenticatedActor;

/**
 * A handler that breaks each injection and use rule once.
 */
final readonly class BrokenNoteHandler
{
    public function __construct(
        #[Locked]
        private NoteRecordResolver $noteResolver,
        #[Resolver]
        #[Scoped([AuthenticatedActor::class])]
        #[ResolvesAs(ModelResolver::ONE)]
        private NoteRecordResolver $notes,
        #[ResolvesAs(ModelResolver::OPTION)]
        private NoteRecordResolver $absentNote,
        #[Locked]
        private string $title,
    ) {}

    public function handle(#[ResolvesAs(ModelResolver::ONE)] NoteRecordResolver $note, string $id): void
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
