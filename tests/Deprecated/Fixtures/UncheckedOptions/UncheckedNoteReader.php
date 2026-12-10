<?php

declare(strict_types=1);

namespace Tests\Fixtures\UncheckedOptions;

use App\Deprecated\Support\Resolver\Attributes\Optional;
use PhpOption\Option;
use Tests\Fixtures\ResolverShapes\NoteRecord;
use Tests\Fixtures\ResolverShapes\NoteRecordResolver;

/**
 * Reads its optional note as if it were always there.
 */
final readonly class UncheckedNoteReader
{
    /**
     * @param  NoteRecordResolver<Option<NoteRecord>>  $note
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private NoteRecordResolver $note,

    ) {}

    public function note(): NoteRecord
    {
        $note = $this->note->resolve();

        return $note->get();
    }
}
