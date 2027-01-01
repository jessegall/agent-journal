<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Exceptions\LinkRefused;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\Support\NoteLinker;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteLinker::class)]
final class NoteLinkerTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_who_wrote_a_note_links_it_to_a_record_once(): void
    {
        $this->actor();

        $note = $this->note('Winter coats');
        $other = $this->note('Winter boots');
        $links = $this->app->make(NoteLinker::class);

        $links->linkTo($note->id, $other);
        $links->linkTo($note->id, $other);

        $this->assertEquals([$other], $this->app->make(LinkReader::class)->subjectsOf($note));
    }

    public function test_an_agent_that_may_not_change_the_note_is_refused(): void
    {
        $this->actor();

        $writer = $this->agentActor();
        $note = $this->asActor($writer, fn (): RecordReference => $this->note('Winter coats'));
        $other = $this->note('Winter boots');
        $agent = $this->agentActor();
        $links = $this->app->make(NoteLinker::class);

        $this->assertThrows(fn () => $this->asActor($agent, fn () => $links->linkTo($note->id, $other)), LinkRefused::class);
        $this->assertDatabaseCount('record_links', 0);
    }

    public function test_a_record_that_is_not_there_is_refused(): void
    {
        $this->actor();

        $note = $this->note('Winter coats');
        $gone = new RecordReference($note->type, '01m0000000000000000000000a');
        $links = $this->app->make(NoteLinker::class);

        $this->assertThrows(fn () => $links->linkTo($note->id, $gone), LinkRefused::class);
        $this->assertDatabaseCount('record_links', 0);
    }

    /**
     * A new note of whoever acts.
     */
    private function note(string $title): RecordReference
    {
        $note = $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new($title)));

        return RecordReference::to(Note::class, $note->id);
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
