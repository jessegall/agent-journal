<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Storage\StorageReport;
use App\Engine\Storage\Sources\DatabaseStorage;
use App\Engine\Storage\Commands\AnnounceStorageChange\AnnounceStorageChangeCommand;
use App\Engine\Storage\Enums\StorageKind;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Commands\DeleteLink\DeleteLinkCommand;
use App\Engine\Records\Commands\HandOverRecord\HandOverRecordCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\InstallationName;
use Domain\Artifacts\Commands\CreateArtifact\CreateArtifactCommand;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Models\Artifact;
use Domain\Autofill\Tests\Support\SeedsDrafts;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Models\Comment;
use Domain\Core\Agents\Dto\OnMachine;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Commands\HandInReport\HandInReportCommand;
use Domain\Documents\Commands\ReadDocument\ReadDocumentCommand;
use Domain\Documents\Commands\RestoreDocument\RestoreDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\HandInReportData;
use Domain\Documents\Data\ReadDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Enums\DocumentScope;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Models\Document;
use Domain\Machines\Commands\HearConnectionService\HearConnectionServiceCommand;
use Domain\Machines\Commands\KeepProgram\KeepProgramCommand;
use Domain\Machines\Commands\MakeMachineKeys\MakeMachineKeysCommand;
use Domain\Machines\Commands\NoteSilentService\NoteSilentServiceCommand;
use Domain\Machines\Commands\RecordMachineReport\RecordMachineReportCommand;
use Domain\Machines\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Machines\Commands\RenameMachine\RenameMachineCommand;
use Domain\Machines\Commands\StopMachineRight\StopMachineRightCommand;
use Domain\Machines\Contracts\SealedProgramSource;
use Domain\Machines\Data\MachineStateData;
use Domain\Machines\Data\RenameMachineData;
use Domain\Machines\Dto\SealedProgram;
use Domain\Machines\Enums\MachineRight;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineProgram;
use Domain\Machines\Support\ProgramDownload;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Notes\Commands\DeleteNote\DeleteNoteCommand;
use Domain\Notes\Commands\ReadNote\ReadNoteCommand;
use Domain\Notes\Commands\UpdateNote\UpdateNoteCommand;
use Domain\Notes\Data\UpdateNoteData;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\DeletePhase\DeletePhaseCommand;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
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
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Commands\UntagRecords\UntagRecordsCommand;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Data\UntagRecordsData;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\MoveTask\MoveTaskCommand;
use Domain\Tasks\Commands\ReadTask\ReadTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\MoveTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Terminals\Commands\DisconnectChatOfEndedRun\DisconnectChatOfEndedRunCommand;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Generator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Makes what happens to the records of the journal happen, such as a task, a document or a comment.
 */
trait MakesRecordEvents
{
    use AsksWhatRecordsCanDo;
    use MakesTagPageEvents;
    use OffersMachines;
    use SeedsDrafts;

    /**
     * A task of the actor of the event that is changed, started and finished.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function taskEvents(PageEvent $event): Generator
    {
        $writerId = $event->actorId()->getOrCall($this->viewer()->actorId(...));
        $projectId = $event->idOf('project');
        $taskId = $event->idOf('task')->getOrCall(fn (): string => $this->asActor($writerId, fn (): string => $this->task($projectId)));

        yield 'a task is made';

        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::new(title: 'Fix the login')));

        yield 'a task gets another title';

        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::new(status: TaskStatus::Started)));

        yield 'a task is started';

        $this->dispatch(new CreateTaskLogCommand($taskId, CreateTaskLogData::new('Found it.')));

        yield 'a log line is written';

        $changes = [
            'a task gets another brief' => UpdateTaskData::new(brief: 'It drops after a minute.'),
            'a task gets another priority' => UpdateTaskData::new(priority: 40),
            'a task gets another complexity' => UpdateTaskData::new(complexity: 4),
        ];

        foreach ($changes as $happening => $change) {
            $this->dispatch(new UpdateTaskCommand($taskId, $change));

            yield $happening;
        }

        $this->dispatch(new BlockTaskCommand($taskId, BlockTaskData::new('It waits for the server.')));

        yield 'a task is blocked';

        $this->dispatch(new ReadTaskCommand($taskId));

        yield 'a task is read';

        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::new(status: TaskStatus::Testing)));

        yield 'a task is tested';

        $doneData = UpdateTaskData::new(status: TaskStatus::Completed, outcome: 'It works.');

        $this->dispatch(new UpdateTaskCommand($taskId, $doneData));

        yield 'a task is done';

        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::new(status: TaskStatus::Open)));

        yield 'a task is opened again';

        $cancelledData = UpdateTaskData::new(status: TaskStatus::Cancelled, outcome: 'Not needed.');

        $this->dispatch(new UpdateTaskCommand($taskId, $cancelledData));

        yield 'a task is cancelled';

        $this->made++;

        $this->dispatch(new MoveTaskCommand($taskId, MoveTaskData::new($this->project())));

        yield 'a task moves to another project';

        $agent = $this->agentOn($this->codexAccount("Assignee {$this->made}"));

        $this->dispatch(new AssignTaskCommand($taskId, AssignTaskData::new($agent->id)));

        yield 'a task is assigned';
    }

    /**
     * A document that gets another title and another text.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function documentEvents(PageEvent $event): Generator
    {
        $actorId = $event->actorId()->getOrCall($this->viewer()->actorId(...));
        $documentId = $event->idOf('document')->getOrCall(fn (): string => $this->asActor($actorId, $this->document(...)));

        yield 'a document is made';

        $titleData = UpdateDocumentData::new(title: 'Another guide');

        $this->asActor($actorId, fn () => $this->dispatch(new UpdateDocumentCommand($documentId, $titleData)));

        yield 'a document gets another title';

        $bodyData = UpdateDocumentData::new(body: 'Third.');
        $another = new UpdateDocumentCommand($documentId, $bodyData, isNewRevision: true);

        $this->asActor($actorId, fn () => $this->dispatch($another));

        yield 'a document gets another text';

        $settledData = UpdateDocumentData::new(status: DocumentStatus::Settled);

        $this->asActor($actorId, fn () => $this->dispatch(new UpdateDocumentCommand($documentId, $settledData)));

        yield 'a document is settled';

        $abstractData = UpdateDocumentData::new(abstract: 'What it says now.');

        $this->asActor($actorId, fn () => $this->dispatch(new UpdateDocumentCommand($documentId, $abstractData)));

        yield 'a document gets another summary';

        $first = Document::query()->findOrFail($documentId)->revisions()->orderBy('id')->firstOrFail();

        $this->asActor($actorId, fn () => $this->dispatch(new RestoreDocumentCommand($documentId, $first->id)));

        yield 'an earlier text of a document is restored';

        $this->dispatch(new ReadDocumentCommand($documentId, ReadDocumentData::new(DocumentScope::Whole)));

        yield 'a document is read';

        $this->asActor($actorId, fn () => $this->dispatch(new DraftDocumentCommand()));

        yield 'a document is drafted';

        $otherDocumentId = $this->document();

        yield 'another document is made';

        $this->dispatch(new DeleteDocumentCommand($otherDocumentId));

        yield 'another document is deleted';
    }

    /**
     * A report the agent hands in.
     *
     * @param  PageEvent  $event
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
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function commentEvents(PageEvent $event): Generator
    {
        $record = $event->pageRecord()->getOrCall($this->recordOfType('task', ...));

        if (str_starts_with($record, 'comment:')) {
            yield from $this->replyEvents(Str::after($record, 'comment:'));

            return;
        }

        if (! $this->takesComments($record)) {
            return;
        }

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
     * A reply to the comment of the page, and the comment resolved.
     *
     * @param  string  $commentId
     * @return Generator<int, string>
     */
    private function replyEvents(string $commentId): Generator
    {
        $record = Comment::query()->findOrFail($commentId)->record;
        $data = CreateCommentData::new('It has one now.', $record);

        $this->dispatch(new CreateCommentCommand($data, new Some($commentId)));

        yield 'a comment gets a reply';

        $this->dispatch(new UpdateCommentCommand($commentId, UpdateCommentData::new(isResolved: true)));

        yield 'a comment is resolved';
    }

    /**
     * A tag on the record of the page, given and taken away.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function tagEvents(PageEvent $event): Generator
    {
        $record = $event->pageRecord()->getOrCall($this->recordOfType('task', ...));

        if (str_starts_with($record, 'tag:')) {
            yield from $this->tagPageEvents(Str::after($record, 'tag:'));

            return;
        }

        if ($this->takesTags($record)) {
            yield from $this->taggedRecordEvents($record);
        }

        foreach ($this->taskBeside($event) as $task) {
            yield 'the page lists a task';

            yield from $this->taggedRecordEvents($task);
        }
    }

    /**
     * The record gets a tag and loses it again.
     *
     * @return Generator<int, string>
     */
    private function taggedRecordEvents(string $record): Generator
    {
        $this->dispatch(new TagRecordsCommand(TagRecordsData::new([$record], ['login'], true)));

        yield 'a record is tagged';

        $this->dispatch(new UntagRecordsCommand(UntagRecordsData::new([$record], ['login'])));

        yield 'a tag is taken away';
    }

    /**
     * A new task in the plan of the page, or of the agent in its chat; none for a page about neither.
     *
     * @return Option<string>
     */
    private function taskBeside(PageEvent $event): Option
    {
        foreach ($event->idOf('plan') as $planId) {
            $status = Plan::query()->findOrFail($planId)->status;

            // Nothing joins a plan that ended, and nobody makes it a draft again.
            if ($status->isEnded()) {
                continue;
            }

            if ($status->isOneOf(PlanStatus::AwaitingApproval, PlanStatus::Approved)) {
                $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::fromPlanStatus(PlanStatus::Draft)));
            }

            $this->dispatch(new CreatePhaseCommand($planId, CreatePhaseData::new('Tagged', 'It stands.')));

            $phaseId = Plan::query()->findOrFail($planId)->phases()->get()->sortBy('id')->last()->id;
            $taskId = $this->task();

            $this->dispatch(new AddPhaseTaskCommand($planId, $phaseId, $taskId));

            return new Some("task:{$taskId}");
        }

        return $event->idOf('inbox')->map(function (string $chatId): string {
            $agent = $this->agentIn($chatId);
            $run = $this->openRunsIn($chatId, $agent)->firstOrFail();

            return $this->asActor($agent, function () use ($run): string {
                $this->app->make(CurrentRun::class)->enter($run->asResource());

                return "task:{$this->task()}";
            });
        });
    }

    /**
     * The record of the page, shared with an agent.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function recordShareEvents(PageEvent $event): Generator
    {
        // An artifact of somebody else stands in the list of the viewer once it is shared with them.
        $isOfViewer = $event->actorId()->filter(fn (string $id): bool => $id === $this->viewer()->actorId())->isDefined();

        if ($isOfViewer) {
            $maker = $this->agentOn($this->codexAccount("Sharer {$this->made}"));
            $data = CreateArtifactData::new(type: ArtifactType::Report, title: "Shared {$this->made}");
            $command = new CreateArtifactCommand($data);
            $artifact = $this->asActor($maker->actorId, fn () => $this->dispatch($command));
            $record = RecordReference::to(Artifact::class, $artifact->id)->toText();
            $audience = Audience::ofActor($this->viewer()->actorId());

            $this->asActor($maker->actorId, fn () => $this->dispatch(new ShareRecordCommand($record, $audience)));

            yield 'an artifact is shared with the viewer';

            return;
        }

        $record = $event->pageRecord()->getOrCall(fn (): string => $this->recordOfType($event->listedType()));

        if (! $this->canBeShared($record)) {
            return;
        }

        $agent = $this->agentOn($this->codexAccount("Reader {$this->made}"));

        $this->openInbox('Readers', [$this->viewer(), $agent]);

        yield 'an agent is made';

        $this->dispatch(new ShareRecordCommand($record, Audience::ofActor($agent->actorId)));

        yield 'a record is shared';

        // A task goes to another by its own command.
        if ($this->canBeHandedOver($record)) {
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
            'book' => "book:{$this->book()}",
            'document' => "document:{$this->document()}",
            'memory' => "memory:{$this->memory()}",
            'metric' => "metric:{$this->metric()}",
            'note' => "note:{$this->note()}",
            'plan' => "plan:{$this->plan()}",
            'question' => "question:{$this->question()}",
            default => "task:{$this->task()}",
        };
    }

    /**
     * A record linked to the chat of the page.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function linkEvents(PageEvent $event): Generator
    {
        $target = $this->recordOfType($event->listedType());

        yield 'a record is made';

        $link = $this->dispatch(new CreateLinkCommand($event->record(), $target));

        yield 'a record is linked';

        $this->dispatch(new DeleteLinkCommand($link->id));

        yield 'a link is taken away';
    }

    /**
     * A memory that gets another text.
     *
     * @param  PageEvent  $event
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

        $weighedData = UpdateMemoryData::new(weight: 3);

        $this->asActor($actorId, fn () => $this->dispatch(new UpdateMemoryCommand($memoryId, $weighedData)));

        yield 'a memory gets another weight';

        $keptData = UpdateMemoryData::new(status: MemoryStatus::Permanent);

        $this->asActor($actorId, fn () => $this->dispatch(new UpdateMemoryCommand($memoryId, $keptData)));

        yield 'a memory is made permanent';

        $otherMemoryId = $this->asActor($actorId, $this->memory(...));

        yield 'another memory is made';

        $this->asActor($actorId, fn () => $this->dispatch(new DeleteMemoryCommand($otherMemoryId)));

        yield 'another memory is deleted';
    }

    /**
     * A note that gets another title.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function noteEvents(PageEvent $event): Generator
    {
        $noteId = $event->idOf('note')->getOrCall($this->note(...));

        yield 'a note is made';

        $this->dispatch(new UpdateNoteCommand($noteId, UpdateNoteData::new(title: 'Another address')));

        yield 'a note gets another title';

        $this->dispatch(new UpdateNoteCommand($noteId, UpdateNoteData::new(text: 'The server is 203.0.113.8.')));

        yield 'a note gets another text';

        $project = $this->project();

        $this->dispatch(new UpdateNoteCommand($noteId, UpdateNoteData::new(project: $project)));

        yield 'a note moves to another project';

        $this->dispatch(new ReadNoteCommand($noteId));

        yield 'a note is read';

        $this->dispatch(new DeleteNoteCommand($this->note()));

        yield 'another note is deleted';
    }

    /**
     * A plan that gets another title and a phase.
     *
     * @param  PageEvent  $event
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

        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::new(brief: 'Release 7.')));

        yield 'a plan gets another brief';

        $phaseId = Plan::query()->findOrFail($planId)->phases()->get()->sortBy('id')->last()->id;
        $taskId = $this->task();

        $this->dispatch(new AddPhaseTaskCommand($planId, $phaseId, $taskId));

        yield 'a phase gets a task';

        $this->dispatch(new RemovePlanTaskCommand($planId, $taskId));

        yield 'a task leaves a plan';

        $this->dispatch(new DeletePhaseCommand($planId, $phaseId));

        yield 'a phase is deleted';

        $data = UpdatePlanData::new(status: PlanStatus::AwaitingApproval);

        $this->dispatch(new UpdatePlanCommand($planId, $data));

        yield 'a plan waits for approval';

        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::new(status: PlanStatus::Approved)));

        yield 'a plan is approved';

        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::new(status: PlanStatus::Cancelled)));

        yield 'a plan is cancelled';

        $this->dispatch(new DeletePlanCommand($this->plan()));

        yield 'another plan is deleted';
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
     * @param  PageEvent  $event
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

        $otherQuestionId = $this->question();

        yield 'another question is asked';

        $contextData = UpdateQuestionData::new(context: 'Postgres, SQLite or MySQL.');

        $this->dispatch(new UpdateQuestionCommand($otherQuestionId, $contextData));

        yield 'a question gets another context';

        $withdrawnData = UpdateQuestionData::new(status: QuestionStatus::Withdrawn);

        $this->dispatch(new UpdateQuestionCommand($otherQuestionId, $withdrawnData));

        yield 'a question is withdrawn';

        $this->dispatch(new DeleteQuestionCommand($otherQuestionId));

        yield 'another question is deleted';
    }

    /**
     * A project that gets another name.
     *
     * @param  PageEvent  $event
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

        $changes = [
            'a project gets another folder' => UpdateProjectData::new(folder: "/Users/someone/moved-{$this->made}"),
            'a project gets another remote' => UpdateProjectData::new(remote: 'https://github.com/acme/notes.git'),
            'a project gets another short name' => UpdateProjectData::new(shortName: 'ABC'),
        ];

        foreach ($changes as $happening => $change) {
            $this->dispatch(new UpdateProjectCommand($projectId, $change));

            yield $happening;
        }
    }

    /**
     * Work on the files of a project, which begins and is given up.
     *
     * @param  PageEvent  $event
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

        $operation = Project::query()->findOrFail($projectId)->allOperations()->sole();
        $data = BreakOffStorageOperationData::new('Docker is away');

        foreach (range(1, StorageOperation::FAILED_TRY_LIMIT) as $try) {
            $this->dispatch(new BreakOffStorageOperationCommand($projectId, $operation->id, $data));
        }

        yield 'the files of a project could not be prepared';
    }

    /**
     * Files of a project that another agent takes to write in.
     *
     * @param  PageEvent  $event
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
     * The service that reaches the machines goes silent and is heard again.
     *
     * @return Generator<int, string>
     */
    private function machineServiceEvents(): Generator
    {
        $this->dispatch(new MakeMachineKeysCommand());
        $this->dispatch(new HearConnectionServiceCommand());

        yield 'the connection service is heard';

        $this->travel(4)->minutes();

        $this->dispatch(new NoteSilentServiceCommand());

        yield 'the connection service goes silent';

        $this->dispatch(new HearConnectionServiceCommand());

        yield 'the connection service is heard again';
    }

    /**
     * The release of the machine program this journal names is fetched and kept.
     *
     * @return Generator<int, string>
     */
    private function machineProgramEvents(): Generator
    {
        $version = $this->app->make(ProgramDownload::class)->version();
        $digests = array_fill_keys(ProgramDownload::SYSTEMS, hash('sha256', 'program'));
        $program = new SealedProgram($version, $digests, array_fill_keys(ProgramDownload::SYSTEMS, '/programs/made'));

        MachineProgram::startFetch($version);

        // Its files stand in a volume a test has none of.
        $programs = $this->createStub(SealedProgramSource::class);
        $programs->method('sealed')->willReturn(new Some($program));

        // Bound anew, as each request forgets the instance it was given.
        $this->app->scoped(SealedProgramSource::class, static fn (): SealedProgramSource => $programs);

        $this->dispatch(new KeepProgramCommand($version, hash('sha256', 'list'), $digests));

        yield 'the machine program is kept';
    }

    /**
     * An agent starts on the machine of the page, or on a new one, and ends.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function machineRunEvents(PageEvent $event): Generator
    {
        $name = $event->idOf('machine')
            ->map(fn (string $id): string => $this->reportingMachine($id))
            ->getOrCall(fn (): string => $this->onlineMachine('Desk '.Str::random(8))->name->get());

        [$chatId, $runId] = $this->terminalChat();

        $parent = $this->app->make(DriverRunStore::class)->findOrFailById($runId);
        $start = self::startAt(new OnMachine($name, new Some($parent->origin()), new None(), new None()));

        $this->asActor($parent->actorId, fn () => $this->dispatch($start));

        yield 'an agent starts on a machine';

        $run = MachineAgent::query()->sole();

        // A run that goes on still takes a place on the machine.
        $this->dispatch(new EndDriverRunCommand($run->run_id));

        $this->dispatch(new DisconnectChatOfEndedRunCommand($run->terminal_chat_id, $run->run_id));

        yield 'an agent ends on a machine';
    }

    /**
     * Has the machine check in, and gives its name. What happened before may have stopped its right to host agents.
     */
    #[WritesRecords('a stopped machine that hosts agents again, as a line connects a new machine alone')]
    private function reportingMachine(string $machineId): string
    {
        DB::table('machines')->where('id', $machineId)
            ->update(['key_digest' => hash('sha256', $this->machineKey($machineId))]);

        $state = MachineStateData::validateAndCreate($this->machineReading(str_repeat('a', 32)));
        $key = $this->machineKey($machineId);

        $this->dispatch(new RecordMachineReportCommand($machineId, $key, $state));

        return Machine::query()->findOrFail($machineId)->name->get();
    }

    /**
     * The machine of the page, or a new one, gets another name and loses its rights; a new one is removed too.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function machineChangeEvents(PageEvent $event): Generator
    {
        $machineId = $event->idOf('machine')->getOrCall(fn (): string => $this->connectedMachine('Desk '.Str::random(8))->id);

        $this->dispatch(new RenameMachineCommand($machineId, new RenameMachineData('Renamed '.Str::random(8))));

        yield 'a machine gets another name';

        foreach (MachineRight::cases() as $right) {
            $this->dispatch(new StopMachineRightCommand($machineId, $right));

            yield 'a right of a machine is stopped';
        }

        // The page of a removed machine is gone with it.
        if ($event->idOf('machine')->isEmpty()) {
            $this->dispatch(new RemoveMachineCommand($machineId));

            yield 'a machine is removed';
        }
    }

    /**
     * The project of the task; none for a task without one.
     *
     * @param  string  $taskId
     * @return Option<string>
     */
    private static function projectIdOf(string $taskId): Option
    {
        return Task::query()->findOrFail($taskId)->project_id;
    }

    /**
     * A notification for whoever looks at the page.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function notificationEvents(PageEvent $event): Generator
    {
        foreach ($event->idOf('notification') as $notificationId) {
            foreach ([NotificationStatus::Read, NotificationStatus::Unread] as $status) {
                $data = UpdateNotificationData::fromNotificationStatus($status);

                $this->dispatch(new UpdateNotificationCommand([$notificationId], $data));

                yield "a notification is marked {$status->value}";
            }

            return;
        }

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
     * What the journal takes on the disk, measured.
     *
     * @return Generator<int, string>
     */
    private function storageEvents(): Generator
    {
        $share = StorageShare::measuredNow(StorageKind::Database, ++$this->made);

        $this->app->make(StorageReport::class)->record(DatabaseStorage::class, [$share]);

        $this->dispatch(new AnnounceStorageChangeCommand());

        yield 'the disk use is measured';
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
