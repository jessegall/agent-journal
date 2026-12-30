<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests\Support;

use Domain\TestExtension\Events\NoteCreated;
use Domain\TestExtension\Models\Note;
use PHPUnit\Framework\Assert;
use Tests\Support\Journal\AssertableJournal;

/**
 * What a journal can be asserted on for notes.
 */
final class NoteAssertableJournal extends AssertableJournal
{
    /**
     * Asserts the notes, the first written first, are these titles.
     *
     * @param  list<string>  $titles
     * @return self
     */
    public function assertNotesRead(array $titles): self
    {
        Assert::assertSame($titles, Note::query()->orderBy('id')->pluck('title')->all());

        return $this->assertRaised(NoteCreated::class, times: count($titles));
    }
}
