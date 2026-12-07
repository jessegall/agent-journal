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
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Child;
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
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Sessions\Dtos\SessionOptions;
use App\Skills\SessionSkillService;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Resolver;
use Generator;
use PhpOption\Option;

#[Atomic]

/**
 * Registers the terminal agent a linked folder's launcher started.
 */
final readonly class RegisterTerminalSessionHandler implements CommandHandler
{
    /**
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Load('linkedFolder')]
        private ProjectResolver $project,

        #[Resolver]
        private AccountResolver $account,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private SessionSkillService $skills,

    ) {}

    /**
     * A new agent of the main agent's profile in the folder's project, its session on the command's terminal driver
     * under the host machine's terminal account, signed in with the token the launcher made, and an inbox shared with
     * the folder's owner, so the owner can talk with it; answers the session id and the skills it was handed.
     *
     * @return Generator<int, ProvisionActorInboxCommand|OpenInboxCommand|OpenSessionCommand, mixed, TerminalRegistration>
     *
     * @throws ProjectFolderRefused when the folder is no longer linked
     * @throws DriverUnknown when no terminal driver runs the command
     * @throws SessionSettingRefused when the driver offers no such model or effort
     */
    public function handle(RegisterTerminalSessionCommand $command): Generator
    {
        $project = $this->project->resolve();
        $folder = $this->linkedFolderOf($project);

        $agent = $this->newAgent($command, $project);
        $agentActor = ActorReference::of($agent);

        yield new ProvisionActorInboxCommand($agentActor, $agent->name);
        yield new OpenInboxCommand([$agentActor, $folder->owningActor()]);

        $options = $this->sessionOptions($command, $folder);

        $sessionId = yield from Child::result(new OpenSessionCommand($agent->id, $options));

        $session = AgentSessionResolver::one($sessionId)->resolve();

        return $this->register($command, $session, $folder);
    }

    /**
     * @throws SessionSettingRefused
     */
    private function assertOffered(TerminalDriver $driver, RegisterTerminalSessionCommand $command): void
    {
        $model = $command->model;

        if (! in_array($model, $driver->models(), true)) {
            throw SessionSettingRefused::notOffered('model', $model, $driver->label());
        }

        $effort = $command->effort;

        if (! in_array($effort, $driver->efforts(), true)) {
            throw SessionSettingRefused::notOffered('effort', $effort, $driver->label());
        }
    }

    /**
     * The agent the terminal session runs, on the base agent profile, in the project.
     */
    private function newAgent(RegisterTerminalSessionCommand $command, Project $project): Agent
    {
        $profileKey = ProfileBase::agent()->key;
        $agent = Agent::create($command->agentName, $profileKey, $project);

        return $agent;
    }

    /**
     * What the session runs on: the offered driver, its account on the folder's host, and the model and effort asked.
     */
    private function sessionOptions(RegisterTerminalSessionCommand $command, HostMachineFolder $folder): SessionOptions
    {
        $driver = $this->offeredDriver($command);
        $account = $this->terminalAccountOf($driver, $folder->host_machine_name);
        $driverKey = $driver->key();

        return new SessionOptions($driverKey, $account->id, $command->model, $command->effort);
    }

    /**
     * @throws ProjectFolderRefused
     */
    private function linkedFolderOf(Project $project): HostMachineFolder
    {
        return Option::fromValue($project->linkedFolder)->getOrThrow(ProjectFolderRefused::folderUnlinked());
    }

    private function offeredDriver(RegisterTerminalSessionCommand $command): TerminalDriver
    {
        $driver = $this->drivers->terminalOfHostCommand($command->hostCommand);
        $this->assertOffered($driver, $command);

        return $driver;
    }

    /**
     * The opened session runs in the host folder under the launcher's token and is handed its skills.
     */
    private function register(
        RegisterTerminalSessionCommand $command,
        AgentSession $session,
        HostMachineFolder $folder,
    ): TerminalRegistration {
        $session->runInHostFolder($folder->id, $command->terminalName);
        $session->issueSessionToken($command->tokenDigest);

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
