<?php

declare(strict_types=1);

namespace App\Agents\Commands\RegisterTerminalSession;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Models\Account;
use App\Actors\ActorReference;
use App\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Agents\Data\TerminalRegistration;
use App\Agents\Exceptions\SessionSettingRefused;
use App\Agents\Models\Agent;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\Contracts\TerminalDriver;
use App\Drivers\DriverService;
use App\Drivers\Exceptions\DriverUnknown;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Profiles\Data\ProfileBase;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\Project;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Projects\HostMachineFolderResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Sessions\AgentSessionService;
use App\Sessions\SessionTokenService;
use App\Skills\SessionSkillService;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;

// ----------[ Resolver Scopes ]----------

#[Scoped(HostMachineFolder::class, [
    new IdScope(new EntryValue('command.hostMachineFolderId')),
    new PredicateScope('linkedOfAnyActor'),
])]

#[Scoped(Project::class, [
    new IdScope(new EntryValue('folder.project_id')),
])]

// ----------[ Class ]----------

#[AtomicChildren('A terminal agent, its inbox and its inbox shared with the owner are made in its folder together.')]
final readonly class RegisterTerminalSessionHandler implements CommandHandler
{
    /**
     * @param  HostMachineFolderResolver<HostMachineFolder>  $folder
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private HostMachineFolderResolver $folder,

        #[ResolvesAs(ModelResolver::ONE)]
        private ProjectResolver $project,

        #[Resolver]
        private AccountResolver $account,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private AgentSessionService $sessions,
        private SessionTokenService $tokens,
        private SessionSkillService $skills,

    ) {}

    /**
     * A new agent of the main agent's profile in the folder's project, its session on the command's terminal driver
     * under the host machine's terminal account, signed in with the token the launcher made, and an inbox shared with
     * the folder's owner, so the owner can talk with it; answers the session id and the skills it was handed.
     *
     * @return Generator<int, ProvisionActorInboxCommand|OpenInboxCommand, string|null, TerminalRegistration>
     *
     * @throws ProjectFolderRefused when the folder is no longer linked
     * @throws DriverUnknown when no terminal driver runs the command
     * @throws SessionSettingRefused when the driver offers no such model or effort
     */
    public function handle(RegisterTerminalSessionCommand $command): Generator
    {
        $folder = $this->linkedFolder();

        $driver = $this->offeredDriver($command);
        $account = $this->terminalAccountOf($driver, $folder->host_machine_name);
        $agent = $this->agentForFolder($command->agentName);

        $agentActor = ActorReference::of($agent);

        yield new ProvisionActorInboxCommand($agentActor, $agent->name);

        yield new OpenInboxCommand([$agentActor, $folder->owningActor()]);

        return $this->register($command, $agent, $driver, $account, $folder);
    }

    /**
     * @throws SessionSettingRefused
     */
    private function assertOffered(TerminalDriver $driver, RegisterTerminalSessionCommand $command): void
    {
        if (! in_array($command->model, $driver->models(), true)) {
            throw SessionSettingRefused::notOffered('model', $command->model, $driver->label());
        }

        if (! in_array($command->effort, $driver->efforts(), true)) {
            throw SessionSettingRefused::notOffered('effort', $command->effort, $driver->label());
        }
    }

    /**
     * @throws ProjectFolderRefused
     */
    private function linkedFolder(): HostMachineFolder
    {
        if (! $this->folder->exists()) {
            throw ProjectFolderRefused::folderUnlinked();
        }

        return $this->folder->resolve();
    }

    private function offeredDriver(RegisterTerminalSessionCommand $command): TerminalDriver
    {
        $driver = $this->drivers->terminalOfHostCommand($command->hostCommand);
        $this->assertOffered($driver, $command);

        return $driver;
    }

    private function agentForFolder(string $name): Agent
    {
        return Agent::create($name, ProfileBase::agent()->key, $this->project->resolve());
    }

    private function register(
        RegisterTerminalSessionCommand $command,
        Agent $agent,
        TerminalDriver $driver,
        Account $account,
        HostMachineFolder $folder,
    ): TerminalRegistration {
        $session = $this->sessions->start($agent, $driver->key(), $account->id, $command->model, $command->effort);
        $session->runInHostFolder($folder->id, $command->terminalName);
        $this->tokens->issueDigest($session, $command->tokenDigest);

        $files = $this->skills->handToTerminal($session);

        return new TerminalRegistration($session->id, $files->files);
    }

    /**
     * The terminal account of the driver on the host, made the first time the host runs a terminal session.
     */
    private function terminalAccountOf(TerminalDriver $driver, string $hostMachineName): Account
    {
        $existing = $this->account->terminal($driver, $hostMachineName)->resolve();

        return $existing ?? Account::create($driver->key(), $hostMachineName, SignInMethod::Terminal);
    }
}
