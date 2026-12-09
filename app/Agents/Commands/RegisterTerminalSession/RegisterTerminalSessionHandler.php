<?php

declare(strict_types=1);

namespace App\Agents\Commands\RegisterTerminalSession;

use App\Accounts\Commands\OpenTerminalAccount\OpenTerminalAccountCommand;
use App\Accounts\Models\Account;
use App\Actors\ActorReference;
use App\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;
use App\Agents\Data\TerminalRegistration;
use App\Agents\Exceptions\SessionSettingRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\Contracts\TerminalDriver;
use App\Drivers\DriverService;
use App\Drivers\Exceptions\DriverUnknown;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\Project;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Dtos\SessionOptions;
use App\Skills\Commands\HandSessionSkills\HandSessionSkillsCommand;
use App\Skills\SessionSkillService;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use Generator;
use PhpOption\Option;

#[Atomic]

/**
 * Registers the terminal agent a linked folder's launcher started.
 */
final readonly class RegisterTerminalSessionHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Load('linkedFolder')]
        private ProjectResolver $project,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private SessionSkillService $skills,

    ) {}

    /**
     * A new agent of the main agent's profile in the folder's project, its session on the command's terminal driver
     * under the host machine's terminal account, signed in with the token the launcher made, and an inbox shared with
     * the folder's owner, so the owner can talk with it; answers the session id and the skills it was handed.
     *
     * @return Generator<
     *     int,
     *     ProvisionActorInboxCommand|OpenInboxCommand|OpenTerminalAccountCommand|OpenSessionCommand
     *     |HandSessionSkillsCommand,
     *     mixed,
     *     TerminalRegistration
     * >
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
        $account = yield from $this->childResult($this->terminalAccountFor($command, $folder));

        $openSession = $this->openSessionFor($command, $agent, $account);

        $opened = yield from $this->childResult($openSession);

        $session = AgentSessionResolver::one($opened->id)->resolve();

        $this->runInTerminal($command, $session, $folder);

        yield new HandSessionSkillsCommand($session->id);

        return $this->registration($session);
    }

    /**
     * @throws SessionSettingRefused
     */
    private function assertOffered(TerminalDriver $driver, RegisterTerminalSessionCommand $command): void
    {
        $driver->assertOffersModel($command->model);
        $driver->assertOffersEffort($command->effort);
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
     * The opened session runs in the host folder under the launcher's token.
     */
    private function openSessionFor(
        RegisterTerminalSessionCommand $command,
        Agent $agent,
        RecordIdentity $account,
    ): OpenSessionCommand {
        $driverKey = $this->offeredDriver($command)->key();
        $options = new SessionOptions($driverKey, $account->id, $command->model, $command->effort);

        return new OpenSessionCommand($agent->id, $options);
    }

    private function terminalAccountFor(
        RegisterTerminalSessionCommand $command,
        HostMachineFolder $folder,
    ): OpenTerminalAccountCommand {
        $driverKey = $this->offeredDriver($command)->key();

        return new OpenTerminalAccountCommand($driverKey, $folder->host_machine_name);
    }

    private function runInTerminal(
        RegisterTerminalSessionCommand $command,
        AgentSession $session,
        HostMachineFolder $folder,
    ): void {
        $session->runInHostFolder($folder->id, $command->terminalName);
        $session->issueSessionToken($command->tokenDigest);
    }

    /**
     * The registration the terminal gets back: its session and the skill files it was just handed.
     */
    private function registration(AgentSession $session): TerminalRegistration
    {
        $session->refresh();
        $resource = $session->load('skillGeneration')->asResource();
        $files = $this->skills->filesFor($resource);

        return new TerminalRegistration($session->id, $files->files);
    }
}
