<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResolverConstructors;

use Tests\Fixtures\ResolverShapes\NoteRecord;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Tests\Fixtures\ResolverShapes\NoteRecordResolver;

/**
 * A handler whose constructor mixes its resolver with its dependency and has no dividers.
 */
final readonly class UnformattedMemoHandler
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
