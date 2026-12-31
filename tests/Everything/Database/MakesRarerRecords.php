<?php

declare(strict_types=1);

namespace Tests\Everything\Database;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\CreateRemovedText\CreateRemovedTextCommand;
use App\Engine\Records\Commands\TransferRecord\TransferRecordCommand;
use App\Mcp\JournalServer;
use App\Models\User;
use Closure;
use Domain\Books\Commands\MarkBookPageRead\MarkBookPageReadCommand;
use Domain\Chat\Data\StartedChatData;
use Domain\Chat\Dto\ChatStartRequest;
use Domain\Chat\Enums\ChatStartAction;
use Domain\Chat\Models\ChatStartReceipt;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Integrations\Commands\AcceptIntegrationProposal\AcceptIntegrationProposalCommand;
use Domain\Integrations\Commands\AddChatRepository\AddChatRepositoryCommand;
use Domain\Integrations\Commands\CreateIntegrationCall\CreateIntegrationCallCommand;
use Domain\Integrations\Commands\KeepRepositoryRefusal\KeepRepositoryRefusalCommand;
use Domain\Integrations\Commands\KeepServiceIcon\KeepServiceIconCommand;
use Domain\Integrations\Commands\LimitAgent\LimitAgentCommand;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\AddChatRepositoryData;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Dto\FoundIcon;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\ImageType;
use Domain\Integrations\Mcp\Tools\CreateIntegrationProposalTool;
use Domain\Integrations\Models\ChatProject;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Models\RepositoryGrant;
use Domain\Integrations\Tests\Support\SeedsServices;
use Domain\JournalLinks\Dto\NewLinkedMessage;
use Domain\JournalLinks\Models\LinkedMessage;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\Machines\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Metrics\Commands\CorrectMetricPoint\CorrectMetricPointCommand;
use Domain\Metrics\Dto\PointCorrection;
use Domain\Metrics\Models\Metric;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plugins\Commands\CreatePluginProposal\CreatePluginProposalCommand;
use Domain\Plugins\Commands\GiveFindings\GiveFindingsCommand;
use Domain\Plugins\Data\CreatePluginProposalData;
use Domain\Plugins\Data\GiveFindingsData;
use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Tests\Support\SeedsPluginPages;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Data\StoreValueData;
use Domain\Scripts\Models\Script;
use Domain\Tasks\Commands\ChooseTaskProjects\ChooseTaskProjectsCommand;
use Domain\Tasks\Data\ChooseTaskProjectsData;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Models\Task;
use Domain\Terminals\Dto\TerminalScreen;
use Domain\Terminals\Models\TerminalMenu;
use Tests\Support\Attributes\WritesRecords;

/**
 * Makes one record of each type no page of the journal needs an address for, around the same chat, task and project.
 */
trait MakesRarerRecords
{
    use SeedsAssignments;
    use SeedsJournalLinks;
    use SeedsPluginPages;
    use SeedsServices;
    use SeedsTransfers;

    /**
     * What makes each of them, by a name of its own.
     *
     * @return array<string, Closure(): mixed>
     */
    private function rarerRecords(): array
    {
        return [
            'a text that was removed' => fn () => $this->dispatch(CreateRemovedTextCommand::ofKey('tasks/overview')),
            'a record given away' => $this->giveNoteAway(...),
            'a session of a driver' => fn () => $this->recordSession(
                $this->chatAgent(),
                TerminalDriver::class,
                'session-1',
            ),
            'a page of a book that was read' => $this->readBookPage(...),
            'a request that started a chat' => $this->keepChatStart(...),
            'work one agent gave another' => fn () => $this->assignedFamily(),
            'messages on their way to an agent' => $this->deliverMessages(...),
            'a chat with a GitHub account' => $this->useGithubInChat(...),
            'a described service' => $this->describeService(...),
            'the services an agent may use' => $this->limitServices(...),
            'a chat with another journal' => $this->linkJournal(...),
            'a task in a plan' => $this->putTaskInPlan(...),
            'a machine that was removed' => fn () => $this->dispatch(
                new RemoveMachineCommand($this->connectedMachine('Removed')->id),
            ),
            'a number that was corrected' => $this->correctNumber(...),
            'a menu of a program in a terminal' => $this->keepMenu(...),
            'a plugin with a check' => $this->checkWithPlugin(...),
            'a plugin an agent proposes' => $this->proposePlugin(...),
            'an address an agent requests' => $this->requestAddress(...),
            'a value a script keeps' => $this->keepScriptValue(...),
            'a test run of a script' => $this->runScriptTests(...),
            'a project chosen for tasks' => $this->chooseProjects(...),
            'a chat at a terminal' => fn () => $this->terminalChat(),
        ];
    }

    /**
     * The agent of the central chat.
     */
    private function chatAgent(): Actor
    {
        return $this->agentIn($this->recordIds['chats/{inbox}']);
    }

    /**
     * @return void
     */
    private function giveNoteAway(): void
    {
        $receiver = $this->chatAgent()->actorId();

        $this->dispatch(new TransferRecordCommand("note:{$this->note()}", $receiver));
    }

    /**
     * @return void
     */
    private function readBookPage(): void
    {
        $pageId = $this->recordIds['books/{book}/pages/{page}'];

        $this->dispatch(new MarkBookPageReadCommand($pageId));
    }

    /**
     * @return void
     */
    private function keepChatStart(): void
    {
        $viewer = $this->viewer();
        $inbox = $this->domain(InboxesApi::class)->findOrFailById($this->recordIds['chats/{inbox}']);
        $chat = new StartedChatData($this->chatAgent()->actorId(), $inbox);
        $request = new ChatStartRequest(ChatStartAction::ByUser, hash('sha256', 'key'), hash('sha256', 'input'));

        $this->seedAsCommand(static fn () => ChatStartReceipt::create($viewer, $request, $chat));
    }

    /**
     * @return void
     */
    private function deliverMessages(): void
    {
        $inboxId = $this->recordIds['chats/{inbox}'];

        $messages = $this->domain(InboxesApi::class)->findMessages(
            MessageFilters::inInbox($inboxId),
            new MessageHeaders(),
        );

        $messageIds = $messages->keys()->all();
        $causeKey = "inbox:{$inboxId}:".array_last($messageIds);
        $observation = new DeliveryObservation($causeKey, $messageIds, TurnDeliveryStatus::Accepted);

        $this->dispatch(new RecordTurnDeliveryCommand($this->chatAgent()->actorId(), $inboxId, $observation));
    }

    /**
     * @return void
     */
    private function useGithubInChat(): void
    {
        $inboxId = $this->recordIds['chats/{inbox}'];

        $this->setUpSeedsIntegrations();

        $this->fakeGithub();

        $accountId = $this->connectedAccount($this->viewer())->id;
        $repository = self::READABLE_REPOSITORY;

        $this->recordIds['integrations/{integration}'] = $accountId;
        $this->recordIds['integrations/{integration}/lists/{tool}'] = 'repositories';
        $this->recordIds['integrations/built-in/{service}'] = 'ngrok';

        $address = RepositoryAddress::on('github.com', 'octo-test/closed')->get();

        $this->dispatch(
            new SetChatAccountCommand($accountId, SetChatAccountData::new($inboxId, ChatAccountAccess::Chosen)),
        );

        $this->dispatch(new AddChatRepositoryCommand($accountId, AddChatRepositoryData::new($inboxId, $repository)));
        $this->dispatch(new KeepRepositoryRefusalCommand($accountId, $inboxId, $address));

        $projectId = $this->recordIds['projects/{project}'];
        $viewerId = $this->viewer()->actorId();

        $this->seedAsCommand(static fn () => ChatProject::create($inboxId, $projectId, $viewerId));

        $account = IntegrationAccount::query()->findOrFail($accountId);

        $this->seedAsCommand(static fn () => RepositoryGrant::create($account, $address, new Some($inboxId)));
    }

    /**
     * Gives an agent of its own an empty list of services, as a limited one makes no chats.
     */
    private function limitServices(): void
    {
        $agent = Agent::query()->forActorId($this->agentActor()->actorId())->sole();

        $this->dispatch(new LimitAgentCommand($agent->id, new Some([])));
    }

    /**
     * @return void
     */
    private function describeService(): void
    {
        $this->setUpSeedsServices();

        $inboxId = $this->recordIds['chats/{inbox}'];
        $agent = $this->chatAgent();

        $this->asActor($agent, function () use ($agent, $inboxId): void {
            $this->workInRun($agent, $inboxId);

            JournalServer::tool(CreateIntegrationProposalTool::class, [
                'openapi' => $this->weatherSpecification(),
                'reason' => 'Look up the weather',
            ])->assertHasNoErrors();
        });

        $proposal = IntegrationProposal::query()->latest('id')->firstOrFail();

        $this->recordIds['integrations/proposals/{proposal}'] = $proposal->id;

        $draft = ServiceDraftData::ofProposal($proposal);

        $serviceData = $draft->withSignIn($draft->reading->signIns[0]->key, $this->weatherSignIn())
            ->toService('Weather', ActionChoiceData::from(['isAll' => true]), new None());

        $this->dispatch(new AcceptIntegrationProposalCommand($proposal->id, $serviceData));

        $account = IntegrationAccount::query()->latest('id')->firstOrFail();
        $icon = FoundIcon::ofImage('api.weather.example', ImageType::Png, 'sun');
        $callData = CreateIntegrationCallData::new($agent->actorId(), 'forecast', CallOutcome::Done, new Some($inboxId));

        $this->dispatch(new KeepServiceIconCommand($account->id, new Some($icon)));
        $this->dispatch(new CreateIntegrationCallCommand($account->id, $callData));

        // What follows talks to GitHub again, whose address the services took the place of.
        $this->setUpSeedsIntegrations();
    }

    /**
     * @return void
     */
    private function linkJournal(): void
    {
        $link = $this->hostLink($this->viewer());

        $this->remoteMember($link);

        $message = $this->domain(InboxesApi::class)->send($link->inbox_id->get(), 'Hello over there');

        $this->seedAsCommand(static fn () => LinkedMessage::create($link, NewLinkedMessage::local($message->id)));
    }

    /**
     * @return void
     */
    private function putTaskInPlan(): void
    {
        $planId = $this->recordIds['plans/{plan}'];
        $phaseId = $this->dispatch(new CreatePhaseCommand($planId, CreatePhaseData::new('Build', 'It runs.')))->id;

        $this->dispatch(new AddPhaseTaskCommand($planId, $phaseId, $this->task()));
    }

    /**
     * @return void
     */
    private function correctNumber(): void
    {
        $metric = Metric::query()->has('points')->firstOrFail();
        $point = $metric->points()->firstOrFail();

        $this->dispatch(new CorrectMetricPointCommand($metric->id, new PointCorrection($point->id, $point->version, '1')));
    }

    /**
     * @return void
     */
    private function keepMenu(): void
    {
        $menu = base64_encode("1. Yes\n2. No");
        $screen = TerminalScreen::ofSent("{$menu} {$menu}")->get();

        $this->seedAsCommand(static fn () => TerminalMenu::startAsking('claude', $screen));
    }

    /**
     * @return void
     */
    private function checkWithPlugin(): void
    {
        // The container that draws an artifact stands in for every other one until it is taken away.
        $this->app->forgetInstance(ShortLivedContainerRunner::class);

        $this->useImportFolders();

        $this->owner = User::query()->findOrFail($this->viewer()->actorId());

        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run', 'dashboard.show'], [
            'manifestVersion' => 2,
            'dashboard' => [
                'title' => 'Words',
                'command' => ['sh', 'tools/dashboard.sh', '{input}'],
            ],
            'checks' => [[
                'id' => 'php',
                'paths' => ['app/**'],
            ]],
        ]);

        $choice = $this->switchedOnFor($this->projectWithCheckout(), $release);
        $newRelease = $this->stagedImport('2.0.0', ['project.read']);

        $run = $this->checkRunOf($choice, [
            'state' => 'findings',
            'snapshot_folder' => 'kept',
            'findings_count' => 1,
        ], [
            [
                'path' => 'src/Order.php',
                'line' => 11,
                'rule' => 'inline-note',
                'text' => '/** The state. */',
            ],
        ]);

        $data = GiveFindingsData::new('Repair them', $this->chatAgent()->actorId(), false, new FindingFilter(), [], []);

        $this->dispatch(new GiveFindingsCommand($run->plugin_id, $run->id, $data));

        $this->recordIds['plugins/{plugin}'] = $release->pluginId;
        $this->recordIds['plugins/{plugin}/projects/{project}'] = $choice->projectId;
        $this->recordIds['projects/{project}/plugins/{plugin}#{project}'] = $choice->projectId;
        $this->recordIds['plugins/{plugin}/releases/{release}'] = $newRelease->id;
        $this->recordIds['plugins/{plugin}/checks/{run}'] = $run->id;
    }

    /**
     * @return void
     */
    private function proposePlugin(): void
    {
        $location = 'https://git.example/plugins/line-counter.git';

        $data = new CreatePluginProposalData(
            PluginSourceType::Git,
            $location,
            'It checks the code.',
            new None(),
            new None(),
        );

        $this->asActor($this->chatAgent(), fn () => $this->dispatch(new CreatePluginProposalCommand($data)));
    }

    /**
     * @return void
     */
    private function requestAddress(): void
    {
        $agent = $this->agentActor();
        $inboxId = $this->openInbox('Server', [$this->viewer(), $agent])->id;
        $profileId = $this->profile(['access' => []])->id;

        $this->dispatch(new AddProfileAgentCommand($profileId, $agent->actorId()));

        $this->asActor($agent, function () use ($agent, $inboxId, $profileId): void {
            $this->workInRun($agent, $inboxId);

            JournalServer::tool(UpdateProfileTool::class, [
                'profile' => $profileId,
                'access' => ['addresses' => [[
                    'address' => '203.0.113.7',
                    'port' => 22,
                ]]],
                'reason' => 'Read the logs of the server.',
            ])->assertHasNoErrors();
        });
    }

    /**
     * @return void
     */
    private function keepScriptValue(): void
    {
        $data = SetScriptStoreValueData::new('stops', StoreValueData::from(['value' => 3]));
        $scriptId = new Some($this->recordIds['scripts/{script}']);
        $actorId = new Some($this->chatAgent()->actorId());

        $this->dispatch(new SetScriptStoreValueCommand($scriptId, $actorId, new None(), $data));
    }

    /**
     * @return void
     */
    private function runScriptTests(): void
    {
        $script = Script::query()->findOrFail($this->recordIds['scripts/{script}'])->asResource();

        $this->testRunOf($script, [$this->greetingCase()]);
    }

    /**
     * Chooses the project of a task that was made before a task had one.
     */
    #[WritesRecords('a task of an older version, which did not know its project')]
    private function chooseProjects(): void
    {
        $taskId = $this->task();

        Task::query()->whereKey($taskId)->update([
            'project_id' => null,
            'place' => TaskPlace::Unknown,
        ]);

        $data = ChooseTaskProjectsData::new(project: $this->recordIds['projects/{project}'], others: [$taskId]);

        $this->dispatch(new ChooseTaskProjectsCommand($data));
    }
}
