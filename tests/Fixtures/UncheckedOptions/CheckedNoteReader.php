<?php

declare(strict_types=1);

namespace Tests\Fixtures\UncheckedOptions;

use App\Deprecated\Support\Resolver\Attributes\Optional;
use PhpOption\Option;
use Tests\Fixtures\ResolverShapes\NoteRecord;
use Tests\Fixtures\ResolverShapes\NoteRecordResolver;

/**
 * Asks whether its optional note is there before it reads it.
 */
final readonly class CheckedNoteReader
{
    /**
     * @param  NoteRecordResolver<Option<NoteRecord>>  $note
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private NoteRecordResolver $note,

    ) {}

    public function hasNote(): bool
    {
        $note = $this->note->resolve();

        return $note->isDefined() && $note->get()->exists;
    }
}
