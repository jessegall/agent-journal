<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests\Support;

use Domain\TestExtension\Models\Note;
use PHPUnit\Framework\Assert;
use Tests\Support\Journal\AssertableJournal;

/**
 * What a journal can be asserted on for notes.
 */
final class NotesAssertableJournal extends AssertableJournal
{
    /**
     * Asserts the titles of the notes, the oldest first.
     *
     * @param  list<string>  $titles
     * @return self
     */
    public function assertNotesAre(array $titles): self
    {
        Assert::assertSame($titles, Note::query()->oldest('id')->limit(50)->pluck('title')->all());

        return $this;
    }
}
