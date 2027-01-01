<?php

declare(strict_types=1);

namespace Tests\Everything\Database;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Mcp\JournalServer;
use Closure;
use Domain\Artifacts\Commands\CreateArtifact\CreateArtifactCommand;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\CreateAutomationDraftData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\CreateChatPin\CreateChatPinCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\CreateChatPinData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Metrics\Mcp\Tools\StoreMetricTool;
use Domain\Metrics\Models\Metric;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Data\TagRecordsData;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Domain\Toolkits\Commands\RequestToolkitBuild\RequestToolkitBuildCommand;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Images\BuildTargetResolver;
use Domain\Toolkits\Models\ToolkitBuild;
use Tests\Drivers\SeenDocker;

/**
 * Makes what the agent of the central chat has of its own, as an agent changes only that, and notes the input of its
 * tools that is right for each.
 */
trait MakesRecordsOfCaller
{
    /**
     * What the agent makes, by a name of its own.
     *
     * @return array<string, Closure(): mixed>
     */
    private function recordsOfCaller(): array
    {
        return [
            'an automation with its draft' => $this->automateAsCaller(...),
            'a toolkit with an image' => $this->packAsCaller(...),
            'a build that failed' => $this->failBuildAsCaller(...),
            'an agent below it that is done' => $this->startAgentAsCaller(...),
            'what it shows in the chat' => $this->showAsCaller(...),
            'a chat with messages' => $this->talkAsCaller(...),
            'what it keeps for others' => $this->keepAsCaller(...),
            'a design it made' => $this->designAsCaller(...),
            'an instruction it proposes' => $this->instructAsCaller(...),
            'a link between two of its records' => $this->linkAsCaller(...),
            'a plan with a task' => $this->planAsCaller(...),
            'what it reads' => $this->readAsCaller(...),
            'a number it records' => $this->noteMetricCalls(...),
            'a question it can answer' => fn () => $this->noteInput('questions_answer', [
                'question' => $this->question(),
                'answer' => 'Postgres.',
            ]),
        ];
    }

    /**
     * Keeps a metric of the caller and the version of a point it can delete.
     */
    private function noteMetricCalls(): void
    {
        $name = 'Successful builds';
        JournalServer::tool(StoreMetricTool::class, ['metric' => $name, 'value' => 12])->assertHasNoErrors();
        $metric = Metric::query()->where('name', $name)->sole();
        $point = $metric->points()->sole();
        $reference = RecordReference::to(Metric::class, $metric->id)->toText();

        $this->noteInput('metrics_store', ['metric' => 'Checks completed', 'value' => 42]);
        $this->noteInput('metrics_read', ['metric' => $reference]);
        $this->noteInput('metrics_delete', [
            'metric' => $reference,
            'point' => $point->id,
            'version' => $point->version,
        ]);
        $this->noteInput('screenshots_create', ['html' => '<h1>Orders</h1>']);
    }

    /**
     * @return void
     */
    private function automateAsCaller(): void
    {
        $place = "inbox:{$this->recordIds['chats/{inbox}']}";
        $fields = self::sendingLater();

        $ofDraft = [
            ...$fields,
            'trigger' => [
                'type' => 'time',
                ...$fields['trigger'],
            ],
        ];

        $data = CreateAutomationData::new(
            'Release watch',
            $place,
            SaidTriggerData::word('Ready'),
            new ChosenActionData('chat.send_message', ['text' => 'Summary']),
        );

        $automationId = $this->dispatch(new CreateAutomationCommand($data))->id;

        $draftId = $this->dispatch(
            new CreateAutomationDraftCommand(CreateAutomationDraftData::new($place, $ofDraft)),
        )->id;

        $this->noteInput('automations_update', [
            'automation' => $automationId,
            'version' => 1,
            ...$fields,
        ]);

        $this->noteInput('automations_delete', [
            'automation' => $automationId,
            'version' => 1,
        ]);

        $this->noteInput('automations_switch', [
            'automation' => $automationId,
            'version' => 1,
            'isOn' => false,
        ]);

        $this->noteInput('automations_run', [
            'automation' => $automationId,
            'version' => 1,
            'requestKey' => 'run-it-now',
        ]);

        $this->noteInput('automation_drafts_delete', ['draft' => $draftId]);

        $this->noteInput('automation_drafts_update', [
            'draft' => $draftId,
            'title' => 'Release of today',
        ]);

        $this->noteInput('automation_drafts_run', [
            'draft' => $draftId,
            'version' => 1,
            'requestKey' => 'try-it',
        ]);

        $this->noteInput('automation_drafts_turn_on', [
            'draft' => $draftId,
            'version' => 1,
        ]);
    }

    /**
     * @return void
     */
    private function packAsCaller(): void
    {
        $data = CreateToolkitEntryData::new('Agent kit', ['python']);
        $key = $this->dispatch(new CreateToolkitEntryCommand($data))->key;
        $imageId = $this->createImage('Agent image', ['php-toolkit'])->id;

        $this->noteInput('toolkits_create', [
            'name' => 'Agent scripts',
            'contents' => ['python'],
        ]);

        $this->noteInput('toolkits_archive', [
            'toolkit' => $key,
            'version' => 1,
        ]);

        $this->noteInput('toolkits_copy', [
            'toolkit' => $key,
            'name' => 'Agent kit again',
        ]);

        $this->noteInput('toolkits_update', [
            'toolkit' => $key,
            'version' => 1,
            'contents' => ['python', 'php'],
        ]);

        $this->noteInput('toolkit_images_add_tool', [
            'image' => $imageId,
            'name' => 'kubectx',
            'lines' => 'RUN apt-get install -y kubectx',
            'check' => 'kubectx --help',
        ]);
    }

    /**
     * @return void
     */
    private function failBuildAsCaller(): void
    {
        $docker = new SeenDocker();

        $docker->exitCode = 1;

        $this->app->instance(DockerService::class, $docker);

        $this->app->make(BuildTargetResolver::class)->observe('claude');

        $this->dispatch(new RequestToolkitBuildCommand(['python-toolkit@1'], 'claude'));

        $this->app->bind(DockerService::class, SeenDocker::class);

        $this->noteInput('toolkit_builds_retry', ['build' => ToolkitBuild::query()->latest('id')->firstOrFail()->id]);
    }

    /**
     * @return void
     */
    private function startAgentAsCaller(): void
    {
        $caller = Agent::query()->forActorIds([$this->current()->actor()->actorId()])->sole()->asResource();
        $child = $this->childOf($caller);

        foreach ($this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($child)) as $inbox) {
            $this->asActor($child, fn (): string => $this->write($inbox->id, 'The tests pass.'));
        }

        $provider = new CodexAccountProvider();
        $model = $provider->models()->everyday();

        $this->noteInput('agents_clean_up', ['agent' => $child->id]);
        $this->noteInput('agents_delete', ['agent' => $child->id]);
        $this->noteInput('agents_delete_work', ['agents' => [$child->id]]);
        $this->noteInput('agents_update', ['agent' => $child->id, 'name' => 'Renamed child']);

        $this->noteInput('agents_create', [
            'name' => 'Another agent',
            'account' => $this->codexAccount('For agents'),
            'driver' => $provider->key(),
            'model' => $model->key(),
            'effort' => $provider->models()->defaultEffort()->key(),
        ]);
    }

    /**
     * @return void
     */
    private function showAsCaller(): void
    {
        $inboxId = $this->recordIds['chats/{inbox}'];
        $address = 'https://example.com/design';
        $data = CreateChatMarkData::new(ChatMarkType::Working, 'The design');

        $this->dispatch(new CreateChatMarkCommand($inboxId, $data));
        $this->dispatch(new CreateChatPinCommand($inboxId, CreateChatPinData::new('The design is ready', $address)));

        $markId = ChatMark::query()->where('type', ChatMarkType::Working)->latest('id')->firstOrFail()->id;

        $this->noteInput('chat_marks_delete', ['mark' => $markId]);
        $this->noteInput('chat_pins_delete', ['destination' => $address]);

        $this->noteInput('chat_pins_create', [
            'text' => 'The new page is ready',
            'destination' => 'https://example.com/page',
        ]);
    }

    /**
     * @return void
     */
    private function talkAsCaller(): void
    {
        $caller = $this->current()->actor();
        $other = $this->agentActor();
        $inboxId = $this->openInbox('Agent chat', [$caller, $other])->id;
        $messageId = $this->write($inboxId, 'Do the tests pass?');
        $answerId = $this->asActor($other, fn (): string => $this->write($inboxId, 'They do.'));

        $message = [
            'inbox' => $inboxId,
            'message' => $messageId,
        ];

        $answer = [
            'inbox' => $inboxId,
            'message' => $answerId,
        ];

        $this->noteInput('inboxes_rename', [
            'inbox' => $inboxId,
            'label' => 'Tests',
        ]);

        $this->noteInput('inboxes_delete', ['inbox' => $inboxId]);

        $this->noteInput('inboxes_add_member', [
            'inbox' => $inboxId,
            'member' => $this->agentActor()->actorId(),
        ]);

        $this->noteInput('inboxes_remove_member', [
            'inbox' => $inboxId,
            'member' => $other->actorId(),
        ]);

        $this->noteInput('chats_create', ['message' => 'Look at the tests.']);

        $this->noteInput('messages_create', [
            'to' => $inboxId,
            'body' => 'Thank you.',
        ]);

        $this->noteInput('messages_read', $answer);
        $this->noteInput('messages_remove_reader', $answer);

        $this->noteInput('messages_update', [
            ...$message,
            'body' => 'Do all tests pass?',
        ]);

        $this->noteInput('messages_delete', $message);

        $this->noteInput('message_reactions_add', [
            ...$answer,
            'reaction' => Reaction::cases()[0]->value,
        ]);

        $this->noteInput('message_reactions_remove', [
            ...$answer,
            'reaction' => Reaction::cases()[0]->value,
        ]);

        $this->noteInput('uploads_update', [
            'inbox' => $inboxId,
            'upload' => $this->fileIn($inboxId),
        ]);
    }

    /**
     * @return void
     */
    private function keepAsCaller(): void
    {
        $caller = $this->current()->actor();
        $notificationId = $this->notificationFor($caller->actorId())->id;

        $this->noteInput('notifications_delete', ['notification' => $notificationId]);

        $this->noteInput('notifications_update', [
            'notifications' => [$notificationId],
            'title' => 'Task 13 is done',
        ]);

        $this->noteInput('journal_invites_withdraw', ['invite' => $this->invite($caller)->id]);
        $this->noteInput('integrations_delete', ['account' => $this->weatherAccount($caller)->id]);
    }

    /**
     * @return void
     */
    private function designAsCaller(): void
    {
        $data = CreateArtifactData::new(type: ArtifactType::Design, title: 'Screens of the agent');

        $this->noteInput('artifacts_publish', [
            'artifact' => $this->dispatch(new CreateArtifactCommand($data))->id,
            'basedOn' => 0,
            'change' => 'The first screen',
            'files' => [
                $this->index('home'),
                [
                    'path' => 'screens/home.html',
                    'text' => '<h1>Orders</h1>',
                ],
            ],
        ]);
    }

    /**
     * @return void
     */
    private function instructAsCaller(): void
    {
        $data = CreateUserInstructionData::new('Agent tone', 'Write short sentences.');

        $this->noteInput('instructions_delete', [
            'instruction' => $this->dispatch(new CreateUserInstructionCommand($data))->id,
        ]);
    }

    /**
     * @return void
     */
    private function linkAsCaller(): void
    {
        $noteId = $this->note();
        $source = "document:{$this->document()}";
        $link = $this->dispatch(new CreateLinkCommand($source, "note:{$noteId}"));

        $this->noteInput('links_delete', ['link' => $link->id]);

        $this->noteInput('links_create', [
            'source' => $source,
            'target' => "task:{$this->recordIds['tasks/{task}']}",
        ]);

        $this->noteInput('records_hand_over', [
            'record' => "note:{$noteId}",
            'to' => $this->recordIds[self::VIEWER],
        ]);
    }

    /**
     * @return void
     */
    private function planAsCaller(): void
    {
        $planId = $this->plan();
        $taskId = $this->task();
        $phaseId = $this->dispatch(new CreatePhaseCommand($planId, CreatePhaseData::new('Build', 'It runs.')))->id;

        $this->dispatch(new AddPhaseTaskCommand($planId, $phaseId, $taskId));

        $this->noteInput('plans_remove_task', [
            'plan' => $planId,
            'task' => $taskId,
        ]);

        $this->noteInput('phases_add_task', [
            'plan' => $planId,
            'phase' => $phaseId,
            'task' => $this->task(),
        ]);

        $this->noteInput('tasks_move', [
            'task' => $this->task(),
            'project' => $this->recordIds['projects/{project}'],
        ]);
    }

    /**
     * @return void
     */
    private function readAsCaller(): void
    {
        $record = "document:{$this->document()}";

        $check = [
            'plugin' => $this->recordIds['plugins/{plugin}'],
            'run' => $this->recordIds['plugins/{plugin}/checks/{run}'],
        ];

        $this->dispatch(new TagRecordsCommand(TagRecordsData::new([$record], ['agent work'])));

        $this->noteInput('tags_read', ['tag' => 'agent work']);

        $this->noteInput('tags_remove', [
            'records' => [$record],
            'names' => ['agent work'],
        ]);

        $this->noteInput('help_read', ['page' => 'chat/how-a-chat-works']);
        $this->noteInput('system_log_read', ['entry' => $this->recordIds['settings/system-log/{entry}']]);
        $this->noteInput('plugin_checks_read', $check);
        $this->noteInput('plugin_files_index', $check);

        $this->noteInput('plugin_releases_read', [
            'plugin' => $this->recordIds['plugins/{plugin}'],
            'release' => $this->recordIds['plugins/{plugin}/releases/{release}'],
        ]);
    }
}
