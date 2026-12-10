<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResolverConstructors;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Tests\Fixtures\ResolverShapes\NoteRecord;
use Tests\Fixtures\ResolverShapes\NoteRecordResolver;

/**
 * A handler whose constructor is already written as the format writes it.
 */
final readonly class FormattedMemoHandler
{
    /**
     * @param  NoteRecordResolver<NoteRecord>  $note
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('noteId'), Lock]
        private NoteRecordResolver $note,

        // ----------[ Dependencies ]----------

        private string $title,

    ) {}

    public function handle(): string
    {
        $this->note->resolve();

        return $this->title;
    }
}
