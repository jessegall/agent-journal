<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverConstructors;

use App\Bus\Attributes\AtomicChildren;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\AuthenticatedActor;
use Tests\Fixtures\ResolverShapes\NoteRecord;
use Tests\Fixtures\ResolverShapes\NoteRecordResolver;

// ----------[ Resolver Scopes ]----------

#[Scoped(NoteRecord::class, [
    AuthenticatedActor::class,
])]

// ----------[ Class ]----------

/**
 * A handler whose constructor is written as the format writes it.
 */

#[AtomicChildren('The fixture shows where the other attributes go.')]
final readonly class FormattedNoteHandler
{
    /**
     * @param  NoteRecordResolver<NoteRecord>  $record
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Bind('noteId'), Locked]
        private NoteRecordResolver $record,

        // ----------[ Dependencies ]----------

        private string $title,

    ) {}

    public function handle(): string
    {
        $this->record->resolve();

        return $this->title;
    }
}
