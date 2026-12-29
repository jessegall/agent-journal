<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Options\Option;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Commands\DeleteLink\DeleteLinkCommand;
use App\Engine\Records\Commands\HandOverRecord\HandOverRecordCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\InstallationName;
use Domain\Autofill\Tests\Support\SeedsDrafts;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Documents\Commands\HandInReport\HandInReportCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\HandInReportData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Notes\Commands\UpdateNote\UpdateNoteCommand;
use Domain\Notes\Data\UpdateNoteData;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Projects\Commands\BreakOffStorageOperation\BreakOffStorageOperationCommand;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\BreakOffStorageOperationData;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Commands\UntagRecords\UntagRecordsCommand;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Data\UntagRecordsData;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Generator;

/**
 * Makes what happens to the records of the journal happen, such as a task, a document or a comment.
 */
trait MakesRecordEvents
{
    use OffersMachines;
    use SeedsDrafts;

    /**
     * A task of the actor of the event that is changed, started and finished.
     *
     * @return Generator<int, string>
     */
    private function taskEvents(PageEvent $event): Generator
    {
        $writerId = $event->actorId()->getOrCall($this->viewer()->actorId(...));
        $taskId = $event->idOf('task')->getOrCall(fn (): string => $this->asActor($writerId, $this->task(...)));

        yield 'a task is made';

        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::new(title: 'Fix the login')));

        yield 'a task gets another title';

        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::new(status: TaskStatus::Started)));

        yield 'a task is started';

        $this->dispatch(new CreateTaskLogCommand($taskId, CreateTaskLogData::new('Found it.')));

        yield 'a log line is written';

        $done = UpdateTaskData::new(status: TaskStatus::Completed, outcome: 'It works.');

        $this->dispatch(new UpdateTaskCommand($taskId, $done));

        yield 'a task is done';
    }

    /**
     * A document that gets another title and another text.
     *
     * @return Generator<int, string>
     */
    private function documentEvents(PageEvent $event): Generator
    {
        $actorId = $event->actorId()->getOrCall($this->viewer()->actorId(...));
        $documentId = $event->idOf('document')->getOrCall(fn (): string => $this->asActor($actorId, $this->document(...)));

        yield 'a document is made';

        $title = UpdateDocumentData::new(title: 'Another guide');

        $this->asActor($actorId, fn () => $this->dispatch(new UpdateDocumentCommand($documentId, $title)));

        yield 'a document gets another title';

        $body = UpdateDocumentData::new(body: 'Third.');
        $another = new UpdateDocumentCommand($documentId, $body, isNewRevision: true);

        $this->asActor($actorId, fn () => $this->dispatch($another));

        yield 'a document gets another text';

        $settled = UpdateDocumentData::new(status: DocumentStatus::Settled);

        $this->asActor($actorId, fn () => $this->dispatch(new UpdateDocumentCommand($documentId, $settled)));

        yield 'a document is settled';
    }

    /**
     * A report the agent hands in.
     *
     * @return Generator<int, string>
     */
    private function reportEvents(PageEvent $event): Generator
    {
        $actorId = $event->actorId()->getOrCall($this->viewer()->actorId(...));
        $data = HandInReportData::new('What a hook costs', 'Two queries can go.', 'All of it.');

        $this->asActor($actorId, fn () => $this->dispatch(new HandInReportCommand($data)));

        yield 'an agent hands in a report';
    }

    /**
     * A comment on the record of the page, which is resolved.
     *
     * @return Generator<int, string>
     */
    private function commentEvents(PageEvent $event): Generator
    {
        $record = $event->pageRecord()->getOrCall($this->recordOfType('task', ...));
        $data = CreateCommentData::new('This needs a test.', $record);

        foreach ($event->idOf('inbox') as $chatId) {
            if ($record === "inbox:{$chatId}") {
                $data = $data->onMessage($this->domain(InboxesApi::class)->send($chatId, 'Here it is.')->id);
            }
        }

        $comment = $this->dispatch(new CreateCommentCommand($data));

        yield 'a comment is written';

        $this->dispatch(new UpdateCommentCommand($comment->id, UpdateCommentData::new(isResolved: true)));

        yield 'a comment is resolved';
    }

    /**
     * A tag on the record of the page, given and taken away.
     *
     * @return Generator<int, string>
     */
    private function tagEvents(PageEvent $event): Generator
    {
        $record = $event->pageRecord()->getOrCall($this->recordOfType('task', ...));

        $this->dispatch(new TagRecordsCommand(TagRecordsData::new([$record], ['login'], true)));

        yield 'a record is tagged';

        $this->dispatch(new UntagRecordsCommand(UntagRecordsData::new([$record], ['login'])));

        yield 'a tag is taken away';
    }

    /**
     * The record of the page, shared with an agent.
     *
     * @return Generator<int, string>
     */
    private function recordShareEvents(PageEvent $event): Generator
    {
        $record = $event->pageRecord()->getOrCall(fn (): string => $this->recordOfType($event->listedType()));
        $agent = $this->agentOn($this->codexAccount("Reader {$this->made}"));

        $this->openInbox('Readers', [$this->viewer(), $agent]);

        yield 'an agent is made';

        $this->dispatch(new ShareRecordCommand($record, Audience::ofActor($agent->actorId)));

        yield 'a record is shared';

        // A task goes to another by its own command.
        if (! str_starts_with($record, 'task:')) {
            $this->dispatch(new HandOverRecordCommand($record, $agent->actorId));

            yield 'a record is handed over';
        }
    }

    /**
     * A new record of the type, as text; a task for a type without a maker here.
     */
    private function recordOfType(string $type): string
    {
        return match ($type) {
            'document' => "document:{$this->document()}",
            'memory' => "memory:{$this->memory()}",
            'note' => "note:{$this->note()}",
            'plan' => "plan:{$this->plan()}",
            'question' => "question:{$this->question()}",
            default => "task:{$this->task()}",
        };
    }

    /**
     * A record linked to the chat of the page.
     *
     * @return Generator<int, string>
     */
    private function linkEvents(PageEvent $event): Generator
    {
        $record = $this->recordOfType($event->listedType());

        yield 'a record is made';

        $link = $this->dispatch(new CreateLinkCommand($event->record(), $record));

        yield 'a record is linked';

        $this->dispatch(new DeleteLinkCommand($link->id));

        yield 'a link is taken away';
    }

    /**
     * A memory that gets another text.
     *
     * @return Generator<int, string>
     */
    private function memoryEvents(PageEvent $event): Generator
    {
        $actorId = $event->actorId()->getOrCall($this->viewer()->actorId(...));
        $memoryId = $event->idOf('memory')->getOrCall(fn (): string => $this->asActor($actorId, $this->memory(...)));

        yield 'a memory is made';

        $data = UpdateMemoryData::new(text: 'Run them all.');

        $this->asActor($actorId, fn () => $this->dispatch(new UpdateMemoryCommand($memoryId, $data)));

        yield 'a memory gets another text';
    }

    /**
     * A note that gets another title.
     *
     * @return Generator<int, string>
     */
    private function noteEvents(PageEvent $event): Generator
    {
        $noteId = $event->idOf('note')->getOrCall($this->note(...));

        yield 'a note is made';

        $this->dispatch(new UpdateNoteCommand($noteId, UpdateNoteData::new(title: 'Another address')));

        yield 'a note gets another title';
    }

    /**
     * A plan that gets another title and a phase.
     *
     * @return Generator<int, string>
     */
    private function planEvents(PageEvent $event): Generator
    {
        $planId = $event->idOf('plan')->getOrCall(fn (): string => $this->planOf($event));

        yield 'a plan is made';

        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::new(title: 'Another plan')));

        yield 'a plan gets another title';

        $this->dispatch(new CreatePhaseCommand($planId, CreatePhaseData::new('Build', 'It stands.')));

        yield 'a plan gets a phase';
    }

    /**
     * A plan the page of the event lists: one its agent makes in the chat, or one of the actor it happens to.
     */
    private function planOf(PageEvent $event): string
    {
        foreach ($event->idOf('inbox') as $chatId) {
            $agent = $this->agentIn($chatId);
            $run = $this->openRunsIn($chatId, $agent)->firstOrFail();

            return $this->asActor($agent, function () use ($run): string {
                $this->app->make(CurrentRun::class)->enter($run->asResource());

                return $this->plan();
            });
        }

        $actorId = $event->actorId()->getOrCall($this->viewer()->actorId(...));

        return $this->asActor($actorId, $this->plan(...));
    }

    /**
     * A question that gets another title and an answer.
     *
     * @return Generator<int, string>
     */
    private function questionEvents(PageEvent $event): Generator
    {
        $questionId = $event->idOf('question')->getOrCall($this->question(...));

        yield 'a question is asked';

        $this->dispatch(new UpdateQuestionCommand($questionId, UpdateQuestionData::new(title: 'Which server?')));

        yield 'a question gets another title';

        $this->dispatch(new AnswerQuestionCommand($questionId, AnswerQuestionData::new('Postgres.')));

        yield 'a question is answered';
    }

    /**
     * A project that gets another name.
     *
     * @return Generator<int, string>
     */
    private function projectEvents(PageEvent $event): Generator
    {
        $projectId = $event->idOf('project')
            ->orElse($event->idOf('task')->flatMap(self::projectIdOf(...)))
            ->getOrCall($this->project(...));

        yield 'a project is made';

        $this->dispatch(new UpdateProjectCommand($projectId, UpdateProjectData::new(name: 'Another project')));

        yield 'a project gets another name';
    }

    /**
     * Work on the files of a project, which begins and is given up.
     *
     * @return Generator<int, string>
     */
    private function storageWorkEvents(PageEvent $event): Generator
    {
        $projectId = $event->idOf('project')->getOrCall($this->project(...));
        $disk = $this->createStub(VolumeDiskReader::class);

        $disk->method('space')->willReturn(new DiskSpace(100_000_000_000, 100_000_000_000));

        $this->app->instance(VolumeDiskReader::class, $disk);

        $this->dispatch(new CreateProjectStorageCommand($projectId));

        yield 'the files of a project are prepared';

        $operation = Project::query()->findOrFail($projectId)->allOperations()->running()->sole();
        $data = BreakOffStorageOperationData::new('Docker is away');

        foreach (range(1, StorageOperation::FAILED_TRY_LIMIT) as $try) {
            $this->dispatch(new BreakOffStorageOperationCommand($projectId, $operation->id, $data));
        }

        yield 'the files of a project could not be prepared';
    }

    /**
     * Files of a project that another agent takes to write in.
     *
     * @return Generator<int, string>
     */
    private function storageLockEvents(PageEvent $event): Generator
    {
        $projectId = $event->idOf('project')->getOrCall($this->project(...));
        $storage = Project::query()->findOrFail($projectId)->getFolderStorage();
        $data = CreateStorageLockData::new('Ada');

        $this->dispatch(new CreateStorageLockCommand($projectId, $storage->id, $this->newActor()->actorId(), $data));

        yield 'another agent writes in the files of a project';
    }

    /**
     * A machine that gets a line and then connects.
     *
     * @return Generator<int, string>
     */
    private function machineEvents(): Generator
    {
        $this->connectedMachine('Laptop');

        yield 'a machine connects';
    }

    /**
     * The project of the task; none for a task without one.
     *
     * @return Option<string>
     */
    private static function projectIdOf(string $taskId): Option
    {
        return Task::query()->findOrFail($taskId)->project_id;
    }

    /**
     * A notification for whoever looks at the page.
     *
     * @return Generator<int, string>
     */
    private function notificationEvents(): Generator
    {
        $this->notificationFor($this->viewer()->actorId());

        yield 'a notification comes in';
    }

    /**
     * A form an agent is asked to fill in.
     *
     * @return Generator<int, string>
     */
    private function dialogDraftEvents(): Generator
    {
        $this->waitingDraft();

        yield 'an agent fills in a form';
    }

    /**
     * An alert about the health of the journal.
     *
     * @return Generator<int, string>
     */
    private function healthEvents(): Generator
    {
        $this->showAlert(HealthMeasure::Memory);

        yield 'an alert shows';
    }

    /**
     * The name of the journal and the warnings above every page, changed.
     *
     * @return Generator<int, string>
     */
    private function settingEvents(): Generator
    {
        $this->dispatch(new UpdateSettingCommand(InstallationName::SETTING, 'Another journal'));

        yield 'the journal gets another name';

        $this->dispatch(new UpdateSettingCommand(HealthAlert::SHOWN_ABOVE_PAGES, true));

        yield 'the warnings show above every page';
    }
}
