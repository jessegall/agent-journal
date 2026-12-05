<?php

declare(strict_types=1);

namespace App\Agents\Commands\RegisterTerminalSession;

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
use App\Sessions\AgentSessions;
use App\Sessions\SessionTokenService;
use App\Skills\SessionSkillService;
use Generator;

#[AtomicChildren('A terminal agent, its inbox and its inbox shared with the owner are made in its folder together.')]
final readonly class RegisterTerminalSessionHandler implements CommandHandler
{
    public function __construct(
        private DriverService $drivers,
        private AgentSessions $sessions,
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
        $linked = HostMachineFolder::findLinkedWithId($command->hostMachineFolderId);
        $folder = $linked->getOrThrow(ProjectFolderRefused::folderUnlinked());

        $driver = $this->drivers->terminalOfHostCommand($command->hostCommand);
        $this->assertOffered($driver, $command);
        $account = Account::createForTerminal($driver, $folder->host_machine_name);
        $project = Project::findForId($folder->project_id);
        $agent = Agent::create($command->agentName, ProfileBase::agent()->key, $project);

        $agentActor = ActorReference::of($agent);

        yield new ProvisionActorInboxCommand($agentActor, $agent->name);

        yield new OpenInboxCommand([$agentActor, $folder->owningActor()]);

        $session = $this->sessions->start($agent, $driver->key(), $account->id, $command->model, $command->effort);
        $session->runInHostFolder($folder->id, $command->terminalName);
        $this->tokens->issueDigest($session, $command->tokenDigest);

        $files = $this->skills->handToTerminal($session);

        return new TerminalRegistration($session->id, $files->files);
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
}
