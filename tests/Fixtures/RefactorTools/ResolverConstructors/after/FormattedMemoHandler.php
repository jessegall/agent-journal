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
