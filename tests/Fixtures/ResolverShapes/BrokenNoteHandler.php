<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverShapes;

use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\AuthenticatedActor;

/**
 * A handler that breaks each injection and use rule once.
 */
final readonly class BrokenNoteHandler
{
    public function __construct(
        private NoteRecordResolver $noteResolver,
        #[Resolver]
        #[Scoped([AuthenticatedActor::class])]
        private NoteRecordResolver & RecordResolver $notes,
        #[Locked]
        private string $title,
    ) {}

    public function handle(NoteRecordResolver & RecordResolver $note, string $id): void
    {
        $this->notes->locked()->resolve();
        $this->noteResolver->exists();
        $note->resolve();
        NoteRecordResolver::withScope(fn () => $this->title);
        NoteRecordResolver::oneById(strtolower($id));
        $this->notes->withoutScope(NoteRecordResolver::class);
    }
}
