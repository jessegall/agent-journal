<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Exceptions\LinkRefused;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\Support\NoteLinker;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteLinker::class)]
#[RequiresOptionalDomain(TasksDomain::class)]
final class NoteLinkerTaskTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsTasks;

    public function test_an_agent_links_its_note_to_a_task_it_may_read(): void
    {
        $task = RecordReference::to(Task::class, $this->task()->id);
        $agent = $this->agentActor();
        $note = $this->asActor($agent, fn (): RecordReference => $this->note());
        $links = $this->app->make(NoteLinker::class);

        $this->asActor($agent, fn () => $links->linkTo($note->id, $task));

        $this->assertEquals([$task], $this->app->make(LinkReader::class)->subjectsOf($note));
    }

    public function test_a_deleted_task_is_refused(): void
    {
        $created = $this->task();
        $note = $this->note();
        $links = $this->app->make(NoteLinker::class);

        $this->dispatch(new DeleteTaskCommand($created->id));

        $task = RecordReference::to(Task::class, $created->id);

        $this->assertThrows(fn () => $links->linkTo($note->id, $task), LinkRefused::class);
        $this->assertDatabaseCount('record_links', 0);
    }

    /**
     * A new note of whoever acts.
     */
    private function note(): RecordReference
    {
        $note = $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new('Winter coats')));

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
