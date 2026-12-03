<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Docker\Contracts\DockerService as Docker;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Dtos\AgentRun;
use App\Projects\Dtos\ProjectMounts;
use App\Sessions\Data\ExecutionPolicy;
use Illuminate\Container\Attributes\Config;
use PhpOption\Option;
use SensitiveParameter;

/**
 * Starts a run of an agent in a container of its driver's image: the driver's command, the agent's home volume, its
 * account's login and its session's skills mounted read-only where the driver reads them, and the journal's address and
 * the agent's token, with which its hooks and MCP calls reach the journal.
 */
final readonly class AgentContainerService
{
    /**
     * The host name the journal has inside an agent's container.
     */
    public const string JOURNAL_HOST = 'journal';

    public const string JOURNAL_URL = 'http://'.self::JOURNAL_HOST.':54700';

    public const string TURN_LABEL = 'journal.turn';

    public const string SESSION_LABEL = 'journal.session';

    /**
     * The home folder of the agent's user in every agent image.
     */
    private const string HOME = '/home/agent';

    public function __construct(
        private Docker $docker,
        private AgentImageService $images,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
        #[Config('journal.accounts.root')]
        private string $accounts,
        #[Config('journal.accounts.session_skills_root')]
        private string $sessionSkills,
    ) {}

    /**
     * Builds the driver's image when it changed, and starts the agent's container under the turn's name, labelled with the
     * turn and its session so the container is found by them again; a session in a project starts in its folder.
     *
     * @param  Option<ProjectMounts>  $project
     */
    public function start(
        AgentDriver $driver,
        AgentRun $run,
        string $turnId,
        string $name,
        #[SensitiveParameter]
        string $journalToken,
        Option $project,
    ): Container {
        $image = $this->images->prepare($driver);
        $this->docker->buildImage($image);

        $command = $driver->command($run);

        $mounts = [
            $this->homeOf($driver, $run),
            $this->credentialsOf($driver, $run),
            $this->accountOf($run),
            $this->skillsOf($driver, $run),
            ...$project->map(fn (ProjectMounts $mounts) => $mounts->mounts())->getOrElse([$this->scratchOf($run)]),
        ];

        $workingFolder = $project
            ->map(fn (ProjectMounts $mounts) => $mounts->workingFolder())
            ->getOrElse(ExecutionPolicy::SCRATCH_FOLDER);

        return $this->docker->startContainer(new ContainerStart(
            $image->name(),
            $name,
            $command,
            ['JOURNAL_URL' => self::JOURNAL_URL, 'JOURNAL_TOKEN' => $journalToken],
            [self::JOURNAL_HOST => $this->journalAddress],
            $mounts,
            [self::TURN_LABEL => $turnId, self::SESSION_LABEL => $run->session],
            $workingFolder,
        ));
    }

    /**
     * The agent's home folder under its driver, a volume that outlives each run, so the next run continues its
     * conversation; a volume per driver is filled from that driver's own image, so a switched driver owns its home.
     */
    private function homeOf(AgentDriver $driver, AgentRun $run): Mount
    {
        return new Mount("journal-agent-home-{$run->agent}-{$driver->key()}", self::HOME, false);
    }

    /**
     * The scratch folder a session in no project works in, a volume of its own session that outlives each run.
     */
    private function scratchOf(AgentRun $run): Mount
    {
        return new Mount("journal-scratch-{$run->session}", ExecutionPolicy::SCRATCH_FOLDER, false);
    }

    /**
     * The account's login file, named as the driver names it, mounted read-only where the driver reads it.
     */
    private function credentialsOf(AgentDriver $driver, AgentRun $run): Mount
    {
        $file = basename($driver->credentialsFile());

        return new Mount("{$this->accounts}/{$run->account}/{$file}", $driver->credentialsFile(), true);
    }

    /**
     * The account's whole folder, read-only, for a login the driver reads beside its credentials, such as an API key.
     */
    private function accountOf(AgentRun $run): Mount
    {
        return new Mount("{$this->accounts}/{$run->account}", AgentDriver::ACCOUNT_FOLDER, true);
    }

    /**
     * The skills the session was handed, mounted read-only where the driver reads skills.
     */
    private function skillsOf(AgentDriver $driver, AgentRun $run): Mount
    {
        return new Mount("{$this->sessionSkills}/{$run->session}", $driver->skillsFolder(), true);
    }
}
