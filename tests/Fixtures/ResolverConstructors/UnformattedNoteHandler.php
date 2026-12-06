<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverConstructors;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;
use Tests\Fixtures\ResolverShapes\NoteRecordResolver;

/**
 * A handler whose constructor mixes its resolver with its dependency, names it long and documents nothing.
 */
final readonly class UnformattedNoteHandler
{
    public function __construct(
        private string $title,
        #[Locked]
        #[ResolvesAs(ModelResolver::ONE)]
        private NoteRecordResolver $pendingNote,
    ) {}

    public function handle(): string
    {
        $this->pendingNote->resolve();

        return $this->title;
    }
}
