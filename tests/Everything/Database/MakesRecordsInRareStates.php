<?php

declare(strict_types=1);

namespace Tests\Everything\Database;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Jobs\RunAccountLogin;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Extensions\Commands\KeepExtensionTables\KeepExtensionTablesCommand;
use App\Engine\Extensions\Commands\KeepExtensionVersion\KeepExtensionVersionCommand;
use App\Engine\Extensions\Commands\NoteNewestVersion\NoteNewestVersionCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Data\ExtensionScreenshotData;
use App\Engine\Extensions\Dto\CreateExtensionData;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\InstallationName;
use App\Engine\Sharing\Commands\IssueSharedLink\IssueSharedLinkCommand;
use App\Engine\Sharing\Dto\SharedLinkIssue;
use App\Engine\Sharing\Enums\ShareLifetime;
use App\Engine\Sharing\PublicLinks;
use App\Mcp\JournalServer;
use Closure;
use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Data\ApproveRulesData;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationDraftData;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Mcp\Tools\CreateAutomationTool;
use Domain\Automation\Models\Automation;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\States\ShellLineState;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Integrations\Mcp\Tools\CallIntegrationActionTool;
use Domain\Integrations\Mcp\Tools\CreateIntegrationProposalTool;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Tests\Support\OffersActions;
use Domain\JournalLinks\Commands\CreateGuestLink\CreateGuestLinkCommand;
use Domain\JournalLinks\Dto\GuestRequested;
use Domain\JournalLinks\Models\GuestLink;
use Domain\Machines\Commands\RecordMachineConnection\RecordMachineConnectionCommand;
use Domain\Machines\Data\MachineConnectionData;
use Domain\Machines\Models\Machine;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plugins\Commands\MakeDashboard\MakeDashboardCommand;
use Domain\Plugins\Commands\StartPluginReview\StartPluginReviewCommand;
use Domain\Plugins\Commands\UpdateProjectPlugin\UpdateProjectPluginCommand;
use Domain\Plugins\Commands\UpdateProjectPluginReview\UpdateProjectPluginReviewCommand;
use Domain\Plugins\Dashboards\DashboardButton;
use Domain\Plugins\Data\ProjectPluginReviewData;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Enums\ReviewTime;
use Domain\Plugins\Jobs\RunDashboard;
use Domain\Plugins\Mcp\Tools\CreatePluginProposalTool;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Support\SeedsDashboards;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Jobs\WriteShippedProfiles;
use Domain\Profiles\Models\Profile;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Commands\RestoreProjectBackup\RestoreProjectBackupCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsEarlierInstalls;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Models\Script;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Models\Tag;
use Domain\Terminals\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Tests\Support\VerifiesArchives;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Engine\Extensions\DrawsScreenshots;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\FakeSecretStorage;
use Tests\Support\SeedsSharedLinks;

/**
 * Brings records to a state few of them are in, and notes the input that is right for each: the version that was read,
 * the parts that belong together.
 */
trait MakesRecordsInRareStates
{
    use DrawsScreenshots;
    use OffersActions;
    use OffersMachines;
    use SeedsDashboards;
    use SeedsDesignSystems;
    use SeedsEarlierInstalls;
    use SeedsSharedLinks;
    use VerifiesArchives;

    /**
     * What brings a record to each state, by a name of its own.
     *
     * @return array<string, Closure(): mixed>
     */
    private function rareStates(): array
    {
        return [
            'a change at a service that waits' => $this->prepareServiceChange(...),
            'a service in its second version' => $this->changeService(...),
            'a proposed service that waits' => $this->proposeService(...),
            'an account of a project' => $this->giveProjectAccount(...),
            'an invite for another journal' => fn () => $this->invite($this->viewer()),
            'a volume of an earlier install' => fn () => $this->recordLeft(self::leftBy('first', 'journal-a1', 17)),
            'a design system in use' => $this->useDesignSystem(...),
            'a screen to make again' => $this->noteScreen(...),
            'an instruction that waits' => $this->proposeInstruction(...),
            'a transfer that was previewed' => $this->previewTransfer(...),
            'a copy that is ready' => $this->readyStorage(...),
            'a folder that is gone' => $this->loseFolder(...),
            'a backup that was restored' => $this->restoreBackup(...),
            'a backup of a project that is gone' => $this->leaveBackup(...),
            'a session of an agent at rest' => $this->endSession(...),
            'an agent on another machine' => $this->startOnLaptop(...),
            'an archive that was checked' => $this->checkArchive(...),
            'a built-in profile that was changed' => $this->changeBuiltInProfile(...),
            'an agent that is done' => $this->finishAgent(...),
            'messages whose turn gave up' => $this->giveUpTurn(...),
            'an automation for another chat' => $this->reachAnotherChat(...),
            'a draft of an automation with an agent' => $this->draftAutomation(...),
            'a script that waits' => $this->proposeScript(...),
            'two tags' => $this->tagTwice(...),
            'a toolkit of a user' => $this->makeToolkit(...),
            'a run of an automation that failed' => $this->failAutomationRun(...),
            'a plugin that moved to a next version' => $this->movePlugin(...),
            'a dashboard with a button' => $this->makeDashboard(...),
            'a version of a plugin that is not on yet' => $this->approvePlugin(...),
            'a review of a check that runs' => $this->reviewCheck(...),
            'a plugin that waits with its version' => $this->proposeLoadedPlugin(...),
            'a phase and a task that is in no plan' => $this->planTask(...),
            'a chat of a closed terminal' => $this->closeTerminal(...),
            'forms that go on to a next step' => $this->noteForms(...),
            'an import that failed' => $this->failRepositoryImport(...),
            'a repository that failed to start' => $this->failRepositorySetup(...),
            'an extension version with a screenshot' => $this->noteExtensionScreenshot(...),
            'a request to allow more room on a machine' => $this->noteMachineRoom(...),
            'a guest link in a chat of its own' => $this->noteGuestLink(...),
        ];
    }

    /**
     * Leaves a failed repository operation for the retry action.
     */
    private function failRepositorySetup(): void
    {
        $jobs = Bus::getFacadeRoot();
        Bus::fake([PrepareProjectRepository::class]);

        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Repository to retry', true)));
        $project = Project::query()->findOrFail($created->id);
        $operation = $project->allOperations()->sole();

        $this->dispatch(
            new UpdateStorageOperationCommand($project->id, $operation->id, UpdateStorageOperationData::failedWith()),
        );
        Bus::swap($jobs);

        $this->noteInput('RetryProjectRepositoryCommand', ['target' => $project->id]);
    }

    /**
     * Keeps an extension version with a PNG the settings route can send.
     */
    private function noteExtensionScreenshot(): void
    {
        $extension = new CreateExtensionData(
            'acme/screens',
            'screens',
            'https://github.com/acme/screens',
            $this->viewer()->actorId(),
        );
        $files = ExtensionFiles::pack(['screenshots/one.png' => $this->png(10, 10)]);
        $facts = ExtensionFacts::from(['screenshots' => [new ExtensionScreenshotData('one.png', 'image/png', 10, 10)]]);
        $version = new CreateExtensionVersionData(
            commit: str_repeat('a', 40),
            version: '1.0.0',
            digest: 'first',
            files: $files,
            facts: $facts,
            refusals: [],
        );
        $kept = $this->dispatch(new KeepExtensionVersionCommand($extension, $version));
        $address = 'settings/extensions/versions/{version}/screenshots/{screenshot}';

        $this->recordIds["{$address}#{version}"] = $kept->id;
        $this->recordIds["{$address}#{screenshot}"] = 'one.png';

        $extensionId = $this->recordIds['settings/extensions/{extension}'];
        $installed = Extension::query()->findOrFail($extensionId)->versions()->firstOrFail();
        $this->dispatch(new KeepExtensionTablesCommand($installed->id, []));
        $this->dispatch(new NoteNewestVersionCommand($extensionId, str_repeat('b', 40), 'v1.1.0'));
        $this->noteInput('FetchExtensionUpdateCommand', ['target' => $extensionId, 'asked' => 'walk']);
    }

    /**
     * Keeps a connected machine whose reported capacity exceeds the owner's approval.
     */
    private function noteMachineRoom(): void
    {
        $url = config('app.url');
        $secrets = $this->app->make(SecretStorage::class);
        $this->assertInstanceOf(FakeSecretStorage::class, $secrets);
        $this->secretStorage = $secrets;
        $this->openSecureJournal();
        $this->reachConnectionService();
        $id = $this->processMachine()->id;
        $report = MachineConnectionData::validateAndCreate([
            'door' => 'front',
            'caller' => 'unknown',
            'version' => '1.0.0',
            'protocol' => 1,
            'system' => 'linux-arm',
            'docker' => 'on',
            'places' => 5,
            'memoryBytes' => 4 * 1024 ** 3,
            'diskBytes' => 20 * 1024 ** 3,
            'hasYes' => true,
        ]);
        $this->dispatch(new RecordMachineConnectionCommand(new Some($id), $report));

        $machine = Machine::query()->findOrFail($id);
        $this->noteInput('ApproveMachineRoomCommand', ['target' => $id, ...$machine->reportedGrant()]);
        $this->noteInput('POST machines/service/reports', ['type' => 'alive', 'revision' => 0]);
        config(['app.url' => $url]);
    }

    /**
     * Gives the end action a link and the create endpoint another chat with room for a guest.
     */
    private function noteGuestLink(): void
    {
        $url = config('app.url');
        config(['app.url' => self::SHARED_ORIGIN]);
        $viewer = $this->viewer();
        $agent = $this->chatAgent();
        $inbox = $this->openInbox('One guest', [$viewer, $agent]);
        $digest = hash('sha256', 'guest key');
        $request = new GuestRequested(60, false, $digest, (string) Str::uuid());
        $this->dispatch(new CreateGuestLinkCommand($inbox->id, $request));
        $link = GuestLink::query()->forInbox($inbox->id)->sole();

        $this->noteInput('EndGuestLinkCommand', ['target' => $link->id]);
        $this->recordIds['chats/{inbox}/guest-links#{inbox}'] = $inbox->id;
        $this->noteInput('POST chats/{inbox}/guest-links', [
            'role' => 'read',
            'minutes' => 60,
            'earlier' => false,
            'secretDigest' => hash('sha256', 'another guest'),
            'operationId' => (string) Str::uuid(),
        ]);
        config(['app.url' => $url]);
    }

    /**
     * Notes the input that runs the command or the tool with the records as they are now.
     *
     * @param  string  $name  the short name of a command, or the name of a tool
     * @param  array<string, mixed>  $values  its fields, and as target the record in the address of a command
     */
    private function noteInput(string $name, array $values): void
    {
        $this->recordIds["input:{$name}"] = json_encode($values, JSON_THROW_ON_ERROR);
    }

    /**
     * @return void
     */
    private function prepareServiceChange(): void
    {
        $this->setUpSeedsServices();

        $agent = $this->agentActor();
        $account = $this->weatherAccount($this->viewer());
        $action = $this->nameOf($account, 'createAlert');

        $this->offer($agent, prepares: [$action]);

        $chatId = $this->openInbox('Weather', [$this->viewer(), $agent])->id;

        $this->asActor($agent, function () use ($agent, $action, $chatId): void {
            $this->workInRun($agent, $chatId);

            JournalServer::tool(CallIntegrationActionTool::class, [
                'action' => $action,
                'arguments' => ['city' => 'Gent'],
            ])->assertHasNoErrors();
        });

        $changeId = IntegrationChange::query()->where('account_id', $account->id)->sole()->id;

        $this->noteInput('AllowIntegrationChangeCommand', ['target' => $changeId]);
        $this->noteInput('RefuseIntegrationChangeCommand', ['target' => $changeId]);
    }

    /**
     * @return void
     */
    private function changeService(): void
    {
        $status = ['get' => [
            'operationId' => 'status',
            'summary' => 'Read the status',
        ]];

        $specification = $this->weatherSpecification(['paths' => ['/status' => $status]]);
        $account = $this->weatherAccount($this->viewer());

        $this->replaceService($account, $this->weatherDraft($specification, new Some($account)));

        $service = $this->serviceOf($account);

        $this->noteInput('TryServiceAgainCommand', ['target' => $service->id]);

        $this->recordIds['integrations/{integration}/versions/{version}/undo#{integration}'] = $account->id;
        $this->recordIds['integrations/{integration}/versions/{version}/undo#{version}'] = (string) $service->version;

        $this->noteInput('RestoreIntegrationDefinitionCommand', [
            'target' => $service->id,
            'version' => $service->version,
        ]);
    }

    /**
     * @return void
     */
    private function proposeService(): void
    {
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Weather to come', [$this->viewer(), $agent])->id;

        $this->asActor($agent, function () use ($agent, $chatId): void {
            $this->workInRun($agent, $chatId);

            JournalServer::tool(CreateIntegrationProposalTool::class, [
                'openapi' => $this->weatherSpecification(),
                'reason' => 'Look up the weather',
            ])->assertHasNoErrors();
        });

        $proposalId = IntegrationProposal::query()->latest('id')->firstOrFail()->id;

        $this->recordIds['integrations/proposals/{proposal}/review#{proposal}'] = $proposalId;

        $this->noteInput('RefuseIntegrationProposalCommand', ['target' => $proposalId]);

        $this->noteInput('integration_proposals_create', [
            'openapi' => $this->weatherSpecification(),
            'reason' => 'Look up the weather',
        ]);
    }

    /**
     * @return void
     */
    private function giveProjectAccount(): void
    {
        // What stands here talks to GitHub, whose address the services took the place of.
        $this->setUpSeedsIntegrations();

        $this->fakeGithub();

        $account = IntegrationAccount::query()->findOrFail($this->recordIds['integrations/{integration}']);
        $projectId = $this->recordIds['projects/{project}'];

        $this->seedAsCommand(
            static fn () => ProjectGithubAccount::create($account, $projectId, self::READABLE_REPOSITORY),
        );

        $this->noteInput('ChooseProjectGithubAccountCommand', [
            'target' => $account->id,
            'project' => $projectId,
        ]);

        $this->noteInput('AddChatRepositoryCommand', [
            'target' => $account->id,
            'inboxId' => $this->recordIds['chats/{inbox}'],
            'repository' => 'octo-test/another',
        ]);
    }

    /**
     * @return void
     */
    private function useDesignSystem(): void
    {
        $viewer = $this->viewer();
        $systemId = $this->systemOf($viewer);

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($systemId)));
        $this->dispatch(new ApproveDesignSystemRulesCommand($systemId, ApproveRulesData::new(1)));

        $this->publishNewRules($viewer, $systemId, 1);

        // The container that draws an artifact stands in for every other one until it is taken away.
        $this->app->forgetInstance(ShortLivedContainerRunner::class);

        $this->noteInput('ApproveDesignSystemRulesCommand', [
            'target' => $systemId,
            'version' => 1,
        ]);

        $this->noteInput('design_systems_search', ['system' => $systemId]);
    }

    /**
     * @return void
     */
    private function noteScreen(): void
    {
        $screen = ArtifactScreen::query()->orderByDesc('id')->firstOrFail();
        $version = ArtifactVersion::queryUnder(Artifact::query())->whereKey($screen->version_id)->firstOrFail();

        $this->noteInput('TryStillScreenAgainCommand', [
            'target' => $version->artifact_id,
            'screen' => $screen->id,
        ]);
    }

    /**
     * @return void
     */
    private function proposeInstruction(): void
    {
        $data = CreateUserInstructionData::new('', 'Write in English.');
        $propose = fn () => $this->dispatch(new CreateUserInstructionCommand($data));
        $instructionId = $this->asActor($this->agentActor(), $propose)->id;

        $this->noteInput('ApproveUserInstructionCommand', ['target' => $instructionId]);
        $this->noteInput('RefuseUserInstructionCommand', ['target' => $instructionId]);
    }

    /**
     * @return void
     */
    private function previewTransfer(): void
    {
        $list = "head\tnone\nfile\ttracked\t100644\taaaa\t4\tREADME";
        $project = $this->readyProject('/projects/transfer');
        $transfer = $this->previewedTransferOf($project, $list, $list);

        $this->noteInput('ChooseProjectTransferCommand', [
            'target' => $project->id,
            'transfer' => $transfer->id,
            'path' => 'README',
            'isChosen' => true,
        ]);
    }

    /**
     * @return void
     */
    private function readyStorage(): void
    {
        $project = $this->readyProject('/projects/copied');
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);

        $docker->output = "new 12 notes.txt\nstash 0 stash@{0} WIP on main\nfingerprint of-the-notes";

        $this->inspectFiles($project);

        $this->noteInput('DeleteProjectStorageCommand', [
            'target' => $project->id,
            'storage' => $copy->id,
            'agreedDigest' => 'of-the-notes',
        ]);

        $this->noteInput('CreateProjectCheckoutCommand', ['target' => $project->id]);
        $this->noteInput('CopyProjectStorageCommand', ['target' => $project->id]);
    }

    /**
     * @return void
     */
    private function loseFolder(): void
    {
        $project = $this->projectIn('/srv/work/atlas');
        $folder = $project->getFolderStorage();
        $missing = StorageInspectionData::of($folder->asResource(), ProjectStorageStatus::Missing, None::create());
        $data = RecordStorageInspectionData::new([$missing]);

        $this->dispatch(new RecordStorageInspectionCommand($project->id, $data));

        $this->noteInput('ReconnectProjectStorageCommand', [
            'target' => $project->id,
            'storage' => $folder->id,
            'folder' => '/srv/work/atlas-moved',
        ]);
    }

    /**
     * @return void
     */
    private function restoreBackup(): void
    {
        $project = $this->readyProject('/projects/restored');
        $backup = $this->writtenBackup($project, $this->app->make(SecretStorage::class));
        $docker = $this->agentsDocker();
        $operation = $this->dispatch(new RestoreProjectBackupCommand($project->id, $backup->id));

        $docker->output = 'restore unpacked';

        $this->app->call(new RestoreBackupIntoVolume($project->id, $operation->id)->handle(...));

        $restored = Project::query()->findOrFail($project->id)->getOperation($operation->id);

        $this->noteInput('SwitchProjectStorageCommand', [
            'target' => $project->id,
            'storage' => $restored->storage_id,
        ]);

        $this->noteInput('RestoreProjectBackupCommand', [
            'target' => $project->id,
            'backup' => $backup->id,
        ]);
    }

    /**
     * @return void
     */
    private function leaveBackup(): void
    {
        $project = $this->readyProject('/projects/left');

        $this->writtenBackup($project, $this->app->make(SecretStorage::class));

        // The job that takes away what is left of the project would take the key of the backup too.
        Bus::fake([RemoveProjectLeftover::class]);

        $leftover = $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::new()));

        $this->noteInput('RestoreProjectLeftoverCommand', ['target' => $leftover->id]);
    }

    /**
     * @return void
     */
    private function endSession(): void
    {
        $agent = $this->agentActor();
        $session = $this->recordSession($agent, StreamJsonDriver::class, 'claude-at-rest', None::create());

        foreach (DriverRun::query()->where('actor_id', $agent->actorId())->pluck('id') as $runId) {
            $this->dispatch(new EndDriverRunCommand($runId));
        }

        $this->noteInput('StartFreshSessionCommand', [
            'target' => $agent->actorId(),
            'session' => $session->id,
            'version' => AgentSession::query()->findOrFail($session->id)->version,
        ]);
    }

    /**
     * @return void
     */
    private function startOnLaptop(): void
    {
        [, $runId] = $this->terminalChat();

        $parent = DriverRun::query()->findOrFail($runId)->asResource();
        $source = $this->onlineMachine('Laptop 1');
        $start = $this->startOnMachine($source, $parent);

        $destination = $this->onlineMachine('Laptop 2');
        $this->recordIds['machine move source'] = $source->id;
        $this->recordIds['machine move destination'] = $destination->id;

        $this->asActor($parent->actorId, fn () => $this->dispatch($start));

        $agentId = MachineAgent::query()->latest('id')->firstOrFail()->id;

        $this->noteInput('MoveMachineAgentCommand', [
            'target' => $agentId,
            'machine' => 'Laptop 2',
        ]);

        $this->noteInput('StopMachineAgentCommand', ['target' => $agentId]);
    }

    /**
     * @return void
     */
    private function checkArchive(): void
    {
        $files = $this->zipArchiveOf(['duckdb' => $this->program('linux/arm64')]);
        $archive = $this->checkedArchive($this->servedArchive($files));

        $this->noteInput('ImportToolkitArchiveCommand', ['target' => $archive->id]);
    }

    /**
     * @return void
     */
    private function changeBuiltInProfile(): void
    {
        $this->app->call([new WriteShippedProfiles(), 'handle']);

        $profile = Profile::query()->shippedAs('reviewer')->sole();

        $this->dispatch(new UpdateProfileCommand($profile->id, UpdateProfileData::new(brief: 'Mine.')));

        $this->noteInput('ResetProfileCommand', [
            'target' => $profile->id,
            'parts' => ['brief'],
        ]);
    }

    /**
     * @return void
     */
    private function finishAgent(): void
    {
        [, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));

        $this->noteInput('CleanUpAgentCommand', ['target' => $child->id]);
        $this->noteInput('DismissAgentCommand', ['target' => $child->id]);
    }

    /**
     * @return void
     */
    private function giveUpTurn(): void
    {
        $agent = $this->agentActor();
        $inboxId = $this->openInbox('Deliveries', [$this->viewer(), $agent])->id;
        $messageId = $this->write($inboxId, 'Is the folder ready?');

        $observation = new DeliveryObservation(
            "inbox:{$inboxId}:{$messageId}",
            [$messageId],
            TurnDeliveryStatus::Waiting,
            new Some('The folder is not ready.'),
        );

        $delivery = $this->dispatch(new RecordTurnDeliveryCommand($agent->actorId(), $inboxId, $observation));

        $this->noteInput('ResumeTurnDeliveryCommand', [
            'target' => $delivery->id,
            'version' => 1,
        ]);
    }

    /**
     * @return void
     */
    private function reachAnotherChat(): void
    {
        $agent = $this->agentActor();
        $homeId = $this->openInbox('Home', [$this->viewer(), $agent])->id;
        $otherId = $this->openInbox('Other', [$this->viewer(), $agent])->id;

        $this->asActor($agent, function () use ($agent, $homeId, $otherId): void {
            $this->workInRun($agent, $homeId);

            JournalServer::tool(CreateAutomationTool::class, [
                ...self::sendingLater(),
                'chat' => $otherId,
                'requestKey' => 'release-check',
            ])->assertHasNoErrors();
        });

        $automation = Automation::query()->latest('id')->firstOrFail();

        $this->noteInput('DecideAutomationReachCommand', [
            'target' => $automation->id,
            'version' => $automation->version,
            'approved' => true,
        ]);

        $this->noteInput('CreateAutomationCommand', [
            ...self::sayingReady(),
            'place' => "inbox:{$this->recordIds['chats/{inbox}']}",
        ]);

        $ofUser = Automation::query()->findOrFail($this->recordIds['automations/{automation}']);

        $this->noteInput('UpdateAutomationCommand', [
            ...self::sayingReady(),
            'target' => $ofUser->id,
            'version' => $ofUser->version,
        ]);
    }

    /**
     * An automation that writes in its chat once somebody said the word, as a form and a tool send it.
     *
     * @return array<string, mixed>
     */
    private static function sayingReady(): array
    {
        return [
            'title' => 'Release watch',
            'trigger' => SaidTriggerData::word('Ready')->toArray(),
            'action' => new ChosenActionData('chat.send_message', ['text' => 'Summary'])->toArray(),
        ];
    }

    /**
     * An automation that writes in its chat at a time, as a tool sends it.
     *
     * @return array<string, mixed>
     */
    private static function sendingLater(): array
    {
        return [
            'title' => 'Release check',
            'trigger' => [
                'localTime' => '2099-02-01T09:00',
                'timezone' => 'UTC',
            ],
            'action' => [
                'key' => 'chat.send_message',
                'input' => ['text' => 'Check the release.'],
            ],
        ];
    }

    /**
     * @return void
     */
    private function draftAutomation(): void
    {
        $data = CreateAutomationDraftData::new(
            "inbox:{$this->recordIds['chats/{inbox}']}",
            ['title' => 'Release watch'],
        );

        $draftId = $this->dispatch(new CreateAutomationDraftCommand($data))->id;

        $this->noteInput('HandAutomationDraftCommand', [
            'target' => $draftId,
            'timezone' => 'Europe/London',
        ]);
    }

    /**
     * @return void
     */
    private function proposeScript(): void
    {
        $source = "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\n"
            ."ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Hi\"\nEND\n";

        $data = CreateScriptData::new(name: 'For every agent', source: $source);
        $propose = fn () => $this->dispatch(new CreateScriptCommand(None::create(), $data));

        $this->noteScript($this->asActor($this->agentActor(), $propose)->id);
    }

    /**
     * Notes the script with the revision that is its newest now, as the copies of a journal can bring a newer one.
     */
    private function noteScript(string $scriptId): void
    {
        $this->noteInput('ApproveScriptCommand', [
            'target' => $scriptId,
            'revision' => Script::query()->findOrFail($scriptId)->firstNewestRevision()->get()->id,
        ]);
    }

    /**
     * @return void
     */
    private function tagTwice(): void
    {
        $record = "task:{$this->recordIds['tasks/{task}']}";

        $this->dispatch(new TagRecordsCommand(TagRecordsData::new([$record], ['release', 'releases'])));

        $ids = Tag::query()->whereIn('name', ['release', 'releases'])->orderBy('name')->pluck('id')->all();

        $this->noteInput('JoinTagsCommand', [
            'target' => $ids[1],
            'into' => $ids[0],
        ]);

        $this->noteInput('UntagRecordsCommand', [
            'records' => [$record],
            'names' => ['release'],
        ]);

        $this->noteInput('HandOverRecordsOfCommand', [
            'type' => 'document',
            'owner' => $this->chatAgent()->actorId(),
            'receiver' => $this->viewer()->actorId(),
        ]);
    }

    /**
     * @return void
     */
    private function makeToolkit(): void
    {
        $data = CreateToolkitEntryData::new('Scripting', ['python']);
        $toolkit = $this->dispatch(new CreateToolkitEntryCommand($data));

        $this->noteInput('CreateToolkitEntryCommand', [
            'name' => 'Scripts',
            'contents' => ['python'],
        ]);

        $this->noteInput('ArchiveToolkitEntryCommand', ['target' => $toolkit->id]);

        $this->noteInput('UpdateToolkitEntryCommand', [
            'target' => $toolkit->id,
            'version' => 1,
            'contents' => ['python', 'php'],
        ]);

        $tool = [
            'name' => 'kubectx',
            'lines' => 'RUN apt-get install -y kubectx',
            'check' => 'kubectx --help',
        ];

        $this->noteInput('SaveCustomToolCommand', [
            'target' => $this->recordIds['images/{image}'],
            ...$tool,
        ]);

        $this->noteInput('TestCustomToolCommand', [
            'target' => $this->recordIds['images/{image}'],
            ...$tool,
        ]);
    }

    /**
     * @return void
     */
    private function failAutomationRun(): void
    {
        $automationId = $this->automation();
        $run = $this->dispatch(new RunAutomationNowCommand($automationId, RunNowData::new('first')));

        new PerformAutomationRun($run->id)->failed();

        $this->noteInput('TryAutomationRunAgainCommand', [
            'target' => $automationId,
            'run' => $run->id,
        ]);
    }

    /**
     * @return void
     */
    private function movePlugin(): void
    {
        $first = $this->approvedImport($this->owner, '3.0.0', ['project.read']);
        $second = $this->approvedImport($this->owner, '4.0.0', ['project.read', 'checks.run', 'checks.run-image'], [
            'manifestVersion' => 2,
            'checker' => self::SCANNER_CHECKER,
        ]);
        $choice = $this->switchedOnFor($this->projectWithCheckout(), $first);
        $data = UpdateProjectPluginData::new($second->digest, $choice->grantRevision);
        $update = new UpdateProjectPluginCommand($choice->pluginId, $choice->id, $second->id, $data);
        $moved = $this->asActor($this->owner, fn (): ProjectPluginResource => $this->dispatch($update));
        $next = $this->approvedImport($this->owner, '4.1.0', ['project.read', 'checks.run', 'checks.run-image'], [
            'manifestVersion' => 2,
            'checker' => self::SCANNER_CHECKER,
        ]);

        $this->noteInput('RestoreProjectPluginCommand', [
            'target' => $moved->pluginId,
            'projectPlugin' => $moved->id,
            'seenRevision' => $moved->grantRevision,
        ]);

        $this->noteInput('SearchFoldersAgainCommand', [
            'target' => $moved->pluginId,
            'project' => $moved->projectId,
        ]);

        $this->noteInput('SwitchPluginOffCommand', [
            'target' => $moved->pluginId,
            'project' => $moved->projectId,
            'seenRevision' => $moved->grantRevision,
        ]);

        $this->noteInput('plugin_checks_create', [
            'plugin' => $moved->pluginId,
            'project' => $moved->projectId,
        ]);

        $check = 'plugins/{plugin}/projects/{project}/checks';
        $this->recordIds["{$check}#{plugin}"] = $moved->pluginId;
        $this->recordIds["{$check}#{project}"] = $moved->projectId;

        $failed = $this->checkRunOf($moved, ['state' => 'failed', 'reason' => 'changing']);
        $retry = 'plugins/{plugin}/checks/{run}/retry';
        $this->recordIds["{$retry}#{plugin}"] = $failed->plugin_id;
        $this->recordIds["{$retry}#{run}"] = $failed->id;

        $update = 'plugins/{plugin}/projects/{project}/update/{release}';

        $this->recordIds["{$update}#{plugin}"] = $moved->pluginId;
        $this->recordIds["{$update}#{project}"] = $moved->projectId;
        $this->recordIds["{$update}#{release}"] = $first->id;

        $this->noteInput("POST {$update}", [
            'digest' => $first->digest,
            'seenRevision' => $moved->grantRevision,
        ]);

        $choiceOfProject = [
            'plugin' => $moved->pluginId,
            'projectPlugin' => $moved->id,
        ];

        $seen = [
            ...$choiceOfProject,
            'seenRevision' => $moved->grantRevision,
        ];

        $this->noteInput('project_plugins_compare', [
            ...$choiceOfProject,
            'release' => $first->id,
        ]);

        $this->noteInput('project_plugins_restore', $seen);

        $this->noteInput('project_plugin_access_update', [
            ...$seen,
            'managersMayUpdate' => true,
        ]);

        $this->noteInput('project_plugins_update', [
            ...$seen,
            'release' => $next->id,
            'reviewedDigest' => $next->digest,
        ]);

        $this->noteInput('project_plugin_settings_update', [
            ...$seen,
            'settings' => (object) [],
            'eligiblePaths' => ['app/**'],
            'leftOutPaths' => [],
            'checkRuns' => 'manual',
        ]);
    }

    /**
     * @return void
     */
    private function makeDashboard(): void
    {
        $release = $this->approvedImport(
            $this->owner,
            '5.0.0',
            ['project.read', 'checks.run', 'checks.run-image', 'dashboard.show', 'tools.run'],
            [
                'manifestVersion' => 2,
                'checker' => self::SCANNER_CHECKER,
                'tools' => [[
                    'id' => 'explain',
                    'title' => 'Explain',
                    'description' => 'Explains a rule.',
                    'input' => [
                        'type' => 'object',
                        'properties' => ['rule' => ['type' => 'string']],
                    ],
                    'runs' => 'now',
                    'command' => ['sh', 'tools/explain.sh', '{input}'],
                ]],
                'dashboard' => [
                    'title' => 'Words',
                    'command' => ['sh', 'tools/dashboard.sh', '{input}'],
                ],
            ],
        );

        $choice = $this->switchedOnFor($this->projectWithCheckout(), $release);

        $button = [
            'type' => 'button',
            'label' => 'Explain',
            'tool' => 'explain',
            'fields' => ['rule' => 'twin'],
        ];

        $this->commandEnds(new ContainerResult(new Some(0), (string) json_encode([
            'version' => 1,
            'start' => 'overview',
            'pages' => ['overview' => [
                'title' => 'Overview',
                'blocks' => [$button],
            ]],
        ])));

        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));

        foreach (Queue::pushed(RunDashboard::class) as $job) {
            $this->app->call([$job, 'handle']);
        }

        $this->app->forgetInstance(ShortLivedContainerRunner::class);

        $this->noteInput('PressDashboardButtonCommand', [
            'target' => $choice->pluginId,
            'projectPlugin' => $choice->id,
            'button' => DashboardButton::ofBlock($button)->key(),
        ]);
    }

    /**
     * @return void
     */
    private function approvePlugin(): void
    {
        $release = $this->approvedImport($this->owner, '6.0.0', ['project.read']);
        $project = $this->projectWithCheckout();

        $this->noteInput('SwitchPluginOnCommand', [
            'target' => $release->pluginId,
            'release' => $release->id,
            'project' => $project->id,
            'seenRevision' => 0,
            'checkout' => $project->workingCheckouts()->firstOrFail()->id,
        ]);
    }

    /**
     * @return void
     */
    private function reviewCheck(): void
    {
        $release = $this->approvedImport($this->owner, '7.0.0', ['project.read', 'checks.run']);
        $choice = $this->switchedOnFor($this->projectWithCheckout(), $release);
        $account = Account::query()->findOrFail($this->codexAccount('Reviewer'));
        $models = $account->provider->models();

        $data = ProjectPluginReviewData::new(
            true,
            $account->id,
            $models->everyday()->key(),
            $models->defaultEffort()->key(),
            ReviewTime::Short,
            $choice->grantRevision,
        );

        $this->dispatch(new UpdateProjectPluginReviewCommand($choice->pluginId, $choice->id, $data));

        $values = [
            'state' => 'findings',
            'snapshot_folder' => 'kept',
            'findings_count' => 1,
            'coverage' => [
                'checked' => ['inline-note'],
                'files' => ['src/Order.php'],
                'isComplete' => true,
            ],
        ];

        $findings = [[
            'path' => 'src/Order.php',
            'line' => 11,
            'rule' => 'inline-note',
            'text' => '/** A state. */',
        ]];

        $waiting = $this->checkRunOf($choice, $values, $findings);
        $reviewed = $this->checkRunOf($choice, $values, $findings);

        // The agent of a review starts in a container, which no test does.
        $queue = Queue::getFacadeRoot();

        Queue::fake();

        $review = $this->dispatch(new StartPluginReviewCommand($reviewed->plugin_id, $reviewed->id));

        Queue::swap($queue);

        $this->noteInput('StartPluginReviewCommand', [
            'target' => $waiting->plugin_id,
            'run' => $waiting->id,
        ]);

        $this->noteInput('CancelPluginReviewCommand', [
            'target' => $reviewed->plugin_id,
            'review' => $review->id,
        ]);
    }

    /**
     * @return void
     */
    private function proposeLoadedPlugin(): void
    {
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Plugins', [$this->viewer(), $agent])->id;

        $this->importFolder('8.0.0');

        $this->asActor($agent, function () use ($agent, $chatId): void {
            $this->workInRun($agent, $chatId);

            JournalServer::tool(CreatePluginProposalTool::class, [
                'source' => 'folder',
                'location' => '8.0.0',
                'reason' => 'It checks the code.',
            ])->assertHasNoErrors();
        });

        $proposal = PluginProposal::query()->latest('id')->firstOrFail();
        $release = $proposal->getRelease();

        $this->noteInput('ApprovePluginProposalCommand', [
            'target' => $proposal->id,
            'seenRevision' => 0,
        ]);

        $this->noteInput('plugin_releases_create', [
            'source' => 'folder',
            'location' => '9.0.0',
        ]);

        $this->noteInput('plugin_releases_approve', [
            'plugin' => $release->plugin_id,
            'release' => $release->id,
            'reviewedDigest' => $release->digest,
        ]);

        $this->noteInput('plugin_proposals_create', [
            'source' => 'git',
            'location' => 'https://git.example/plugins/another.git',
            'reason' => 'It checks the texts.',
        ]);
    }

    /**
     * @return void
     */
    private function planTask(): void
    {
        $planId = $this->plan();
        $phase = $this->dispatch(new CreatePhaseCommand($planId, CreatePhaseData::new('Build', 'It runs.')));

        $this->noteInput('AddPhaseTaskCommand', [
            'target' => $planId,
            'phase' => $phase->id,
            'task' => $this->task(),
        ]);
    }

    /**
     * @return void
     */
    private function closeTerminal(): void
    {
        $this->codexAccount('For the terminal');

        $run = $this->dispatch(new RegisterTerminalSessionCommand(
            $this->project(),
            TerminalAgentData::new('Closed', 'gpt-6-luna', 'low'),
            DriverRun::hashOf(Str::random()),
            new CodexAccountProvider(),
            CreateTerminalChatData::new(Str::lower(Str::random())),
        ));

        $this->dispatch(new EndDriverRunCommand($run->id));
    }

    /**
     * @return void
     */
    private function noteForms(): void
    {
        $setting = ShellLineState::TOOL_USES_BEFORE_CLASSIFYING;
        $this->noteInput('settings_reset', ['key' => $setting]);
        $this->noteInput('settings_update', ['key' => $setting, 'value' => '12']);

        $next = ['next' => '/tasks'];
        $place = ['place' => "inbox:{$this->recordIds['chats/{inbox}']}"];

        $this->noteInput('POST setup/github/repositories', $next);
        $this->noteInput('POST setup/local', $next);

        $this->noteInput('POST projects/new', [
            ...$next,
            'name' => 'Atlas again',
            'folder' => '/projects/again',
        ]);

        $this->noteInput('POST users', [
            ...$next,
            'name' => 'Grace',
            'email' => 'grace@example.com',
        ]);

        $this->noteInput('POST setup/github/account', [
            ...$next,
            'token' => self::FAKE_TOKEN,
        ]);

        $this->noteInput('POST join/{user}', ['password' => 'Secret-words-2027']);
        $this->noteInput('POST automation-choices', [...$place, ...self::sayingReady()]);
        $this->noteInput('CreateExampleAutomationsCommand', [
            ...$place,
            'examples' => ['plan'],
            'timezone' => 'Europe/Amsterdam',
        ]);
        $this->noteInput('POST settings/uninstall', ['name' => config('app.name'), 'docker' => false]);

        $this->noteInput('POST automation-sentences', [
            ...$place,
            'sentence' => 'Write a summary each morning.',
            'timezone' => 'Europe/London',
        ]);

        $this->noteChoices();

        $this->noteInput('POST users/{user}/role', ['owner' => true]);

        $this->noteInput('POST credentials/seal', [
            'owner' => 'made-up',
            'secret' => self::FAKE_TOKEN,
        ]);

        $this->noteInput('POST profiles/{profile}', ['name' => 'Another name']);
        $this->noteInput('POST setups/{setup}', ['change' => 'skip']);

        $this->noteInput('POST integrations/services/{source}/read/{integration?}', [
            'spec' => $this->weatherSpecification(),
        ]);

        $this->recordIds['integrations/services/{source}/read/{integration?}#{integration?}'] = '';
        $this->recordIds['profiles/{profile}#{profile}'] = $this->profile(['access' => []])->id;
        $this->recordIds['chat-cards/{card}'] = 'subagents';
        $this->recordIds['hooks/{provider}'] = new ClaudeAccountProvider()->key();
        $this->recordIds['chats/{inbox}/messages/{message}'] = $this->messageIn($this->recordIds['chats/{inbox}']);
        $this->recordIds['accounts/logins/{login}'] = $this->waitingLogin();

        foreach (['DeleteAccountCommand', 'ShareAccountCommand', 'UpdateAccountCommand'] as $command) {
            $this->recordIds["actions/{$command}/{target}"] = $this->codexAccount("For {$command}");
        }

        $notificationId = $this->notificationFor($this->viewer()->actorId())->id;

        $this->recordIds['actions/UpdateNotificationCommand/{target}'] = $notificationId;

        $this->noteInput('POST hooks/{provider}', [
            'session_id' => 'made-up',
            'hook_event_name' => 'UserPromptSubmit',
            'prompt' => 'Go on.',
        ]);

        $this->recordIds['settings/{setting}'] = InstallationName::SETTING;
        $this->recordIds['setups/{setup}'] = 'welcome';
        $this->recordIds['integrations/services/{source}'] = 'openapi';

        $this->recordIds['uploads/texts/{type}/{record}#{type}'] = 'document';
        $this->recordIds['uploads/texts/{type}/{record}#{record}'] = $this->recordIds['documents/{document}'];

        foreach (['users/{user}/role', 'users/{user}/delete'] as $address) {
            $this->recordIds["{$address}#{user}"] = $this->joinedUserId();
        }
    }

    /**
     * The id of a user who accepted the invitation.
     */
    #[WritesRecords('a user that already joined before the walk starts')]
    private function joinedUserId(): string
    {
        $user = $this->newActor();
        $user->joined_at = now()->toImmutable();
        $user->save();

        return $user->actorId();
    }

    /**
     * Keeps a reviewed copy for both publishing and updating a document link.
     */
    private function notePublicShares(): void
    {
        config(['app.url' => self::SHARED_ORIGIN]);
        Storage::fake('shared-copies');
        $this->dispatch(new UpdateSettingCommand(PublicLinks::ON_SETTING, true));
        $this->leaseShared();

        $document = $this->document();
        $reviewed = $this->reviewDocument($document);
        $key = str_repeat('w', 43);
        $issue = new SharedLinkIssue(
            $reviewed['copyId'],
            $reviewed['manifest'],
            hash('sha256', $key),
            $key,
            ShareLifetime::Week,
            0,
            (string) Str::uuid(),
        );
        $link = $this->dispatch(new IssueSharedLinkCommand(new RecordReference('document', $document), $issue));
        $revised = $this->reviewDocument($document);
        $reference = ['type' => 'document', 'id' => $document];
        $fresh = $this->document();
        $review = $this->reviewDocument($fresh);

        foreach (['share', 'share/preview', 'share/show'] as $address) {
            $this->noteInput("POST {$address}", $reference);
        }

        $this->noteInput('POST share/end', [...$reference, 'generation' => $link->generation]);
        $this->noteInput('POST share/update', [
            ...$reference,
            'copyId' => $revised['copyId'],
            'manifestHash' => $revised['manifest'],
            'generation' => $link->generation,
            'operationId' => (string) Str::uuid(),
        ]);
        $secret = str_repeat('x', 43);
        $this->noteInput('POST share/issue', [
            'type' => 'document',
            'id' => $fresh,
            'copyId' => $review['copyId'],
            'manifestHash' => $review['manifest'],
            'generation' => 0,
            'lifetime' => 7,
            'secret' => $secret,
            'secretDigest' => hash('sha256', $secret),
            'operationId' => (string) Str::uuid(),
        ]);
    }

    /**
     * The preview the share dialog reviews before publishing it.
     *
     * @return array{copyId: string, manifest: string}
     */
    private function reviewDocument(string $document): array
    {
        $reference = ['type' => 'document', 'id' => $document];

        return $this->post('/share/preview', $reference, ['Sec-Fetch-Site' => 'same-origin'])->assertOk()->json();
    }

    /**
     * A message in the chat to react to, by its id.
     */
    private function messageIn(string $inboxId): string
    {
        return $this->domain(InboxesApi::class)->send($inboxId, 'The design is ready.')->id;
    }

    /**
     * A sign-in to an account that waits for its code, by its id.
     */
    private function waitingLogin(): string
    {
        $start = new StartAccountLoginCommand(StartAccountLoginData::new(new ClaudeAccountProvider()));

        $loginId = Queue::fakeFor(fn (): string => $this->dispatch($start)->id, [RunAccountLogin::class]);
        $challenge = LoginChallengeData::new('https://claude.ai/oauth/authorize?z-FAKE');

        $this->dispatch(new ShowAccountLoginChallengeCommand($loginId, $challenge));

        return $loginId;
    }

    /**
     * @return void
     */
    private function noteChoices(): void
    {
        $provider = new CodexAccountProvider();

        $choice = [
            'model' => $provider->models()->everyday()->key(),
            'effort' => $provider->models()->defaultEffort()->key(),
        ];

        $this->noteInput('POST chats', [
            ...$choice,
            'body' => 'Look at the tests.',
            'account' => $this->codexAccount('For chats'),
        ]);

        $this->noteInput('POST profiles', [
            ...$choice,
            'driver' => $provider->key(),
            'choices' => [[
                ...$choice,
                'driver' => $provider->key(),
            ]],
        ]);
    }

    /**
     * @return void
     */
    private function failRepositoryImport(): void
    {
        $this->setUpSeedsIntegrations();

        $this->fakeGithub();

        // The jobs of the import are played here, and those of every record after it go to a worker again.
        $jobs = Bus::getFacadeRoot();

        Bus::fake();

        $this->agentsDisk();

        $import = $this->imported($this->connectedAccount($this->viewer())->id, $this->importData());

        $this->failImport($import);

        Bus::swap($jobs);

        $this->noteInput('RetryProjectImportCommand', ['target' => $import->projectId->get()]);
    }
}
