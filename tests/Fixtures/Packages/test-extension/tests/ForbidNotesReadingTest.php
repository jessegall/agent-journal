<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Plans\Models\AheadApproval;
use Domain\TestExtension\Commands\AllowNotesReading\AllowNotesReadingCommand;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Commands\ForbidNotesReading\ForbidNotesReadingCommand;
use Domain\TestExtension\Data\AllowNotesReadingData;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Data\ForbidNotesReadingData;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ForbidNotesReadingCommand::class)]
final class ForbidNotesReadingTest extends EngineTestCase
{
    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_the_button_of_a_user_takes_the_yes_back(): void
    {
        $this->actor();

        $note = $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new('Buy milk')));
        $id = $this->allow($note->id);

        $this->dispatch(new ForbidNotesReadingCommand(new ForbidNotesReadingData($id)));

        $this->assertTrue(AheadApproval::query()->findOrFail($id)->isWithdrawn());
    }

    /**
     * Says yes about the note, and gives the id of the yes from the note the command creates.
     */
    private function allow(string $noteId): string
    {
        $this->dispatch(new AllowNotesReadingCommand(new AllowNotesReadingData($noteId)));

        return Str::afterLast(Note::newestFirst()->firstOrFail()->title, ' ');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
