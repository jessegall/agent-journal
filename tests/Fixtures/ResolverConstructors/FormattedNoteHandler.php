<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverConstructors;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Attributes\Requires;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\AuthenticatedActor;
use Tests\Fixtures\ResolverShapes\NoteRecord;
use Tests\Fixtures\ResolverShapes\NoteRecordResolver;

// ----------[ Scopes ]----------

#[Scoped(NoteRecord::class, [AuthenticatedActor::class])]

// ----------[ Requirements ]----------

#[Requires(NoteRecord::class)]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * A handler whose constructor is written as the format writes it.
 */
final readonly class FormattedNoteHandler
{
    /**
     * @param  NoteRecordResolver<NoteRecord>  $record
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('noteId'), Lock]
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
