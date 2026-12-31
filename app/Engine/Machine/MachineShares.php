<?php

declare(strict_types=1);

namespace App\Engine\Machine;

use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Machine\Dto\MachineDivision;
use App\Engine\Machine\Dto\MachineMemory;
use App\Engine\Machine\Dto\TotalRange;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Settings\StoredSettingValues;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;

/**
 * Divides the memory of the machine: what Docker may use, what the journal's own services need, what stays free, and
 * what is left for agents and their commands.
 */
#[Scoped]
final readonly class MachineShares
{
    /**
     * What Docker may use of the machine, in megabytes; calculated while nobody chose it.
     */
    public const string TOTAL = 'engine.docker_memory';

    /**
     * What agents and their commands may use together, in megabytes; calculated while nobody chose it.
     */
    public const string AGENT_MEMORY = 'engine.agent_memory';

    /**
     * How many agents in containers work at once; calculated while nobody chose it.
     */
    public const string AGENTS_AT_ONCE = 'engine.agents_at_once';

    /**
     * The chosen number at once that stands for no limit: only the memory of the machine holds an agent back then.
     */
    public const int NO_LIMIT = 0;

    /**
     * The bytes in a megabyte, the unit the memory settings count in.
     */
    public const int MEGABYTE = 1024 ** 2;

    /**
     * The bytes in a gigabyte.
     */
    public const int GIGABYTE = 1024 ** 3;

    /**
     * The memory a heavy command counts for, such as a test run or a build.
     */
    public const int HEAVY_COMMAND_BYTES = 1536 * 1024 ** 2;

    /**
     * The memory an agent at work counts for: its container, and the worker of the journal that runs its turn.
     */
    public const int AGENT_BYTES = 768 * 1024 ** 2;

    /**
     * The memory an agent takes in its first minutes, with room to spare: its container and its worker take some 150
     * megabytes together. A test or a build it runs counts for itself.
     */
    public const int STARTING_AGENT_BYTES = 256 * 1024 ** 2;

    /**
     * The connections the database takes, as compose.yaml and the chart start it.
     */
    private const int DATABASE_CONNECTIONS = 500;

    /**
     * The connections the services of the journal keep; each agent at work takes one of the others.
     */
    private const int SERVICE_CONNECTIONS = 100;

    /**
     * How many agents work at once at least, also on a small machine: one takes some 150 megabytes while it runs no
     * command. Up to this number the free swap counts as memory too; above it only free memory does.
     */
    public const int AGENTS_MINIMUM = 3;

    /**
     * How many agents work at once on a machine that says nothing about itself.
     */
    private const int AGENTS_AT_ONCE_UNKNOWN = 6;

    /**
     * The step in which the memory for Docker is given.
     */
    public const int TOTAL_STEP_BYTES = 512 * 1024 ** 2;

    /**
     * The part of somebody's own machine that Docker may use, so their other programs keep the most of it.
     */
    private const float OWN_COMPUTER_PART_LIMIT = 5 / 12;

    /**
     * The least Docker needs on somebody's own machine to run the journal at all.
     */
    private const int OWN_COMPUTER_BYTE_MINIMUM = 4 * self::GIGABYTE;

    /**
     * What somebody's own machine always keeps for its other programs.
     */
    private const int OWN_PROGRAMS_BYTES = 4 * self::GIGABYTE;

    /**
     * The least part of somebody's own machine that can be chosen for Docker.
     */
    private const float OWN_COMPUTER_PART_MINIMUM = 0.25;

    /**
     * The part of somebody's own machine past which Docker leaves little for their other programs.
     */
    private const float OWN_COMPUTER_COMFORTABLE_PART = 2 / 3;

    /**
     * The part of a server, or of what Docker may use, that stays free.
     */
    private const float FREE_PART = 0.1;

    /**
     * What the journal's services need beside the threads that answer requests.
     */
    private const int SERVICES_BYTES = 1638 * 1024 ** 2;

    /**
     * What one thread that answers requests needs.
     */
    private const int THREAD_BYTES = 60 * 1024 ** 2;

    /**
     * The fewest and the most threads that answer requests.
     */
    private const int THREADS_MINIMUM = 8;

    private const int THREADS_LIMIT = 32;

    /**
     * How many processors one command at a time gets.
     */
    private const int CORES_PER_COMMAND = 4;

    public function __construct(
        private MachineReader $machine,
        private ReportedMemoryCache $reports,
        private StoredSettingValues $chosen,
        #[Config('journal.on_server')]
        public bool $isOnServer,
        #[Config('journal.turns.most')]
        private int $givenAgents,
    ) {}

    /**
     * All the memory of the machine the journal runs on; none where it is not known.
     *
     * @return Option<int>
     */
    public function computerBytes(): Option
    {
        $ofDocker = $this->machine->memory()->map(static fn (MachineMemory $memory): int => $memory->totalBytes);

        if ($this->isOnServer) {
            return $ofDocker;
        }

        return $this->reports->totalBytes()->orElse($ofDocker);
    }

    /**
     * What Docker may use now, divided; none where the machine is unknown.
     *
     * @return Option<MachineDivision>
     */
    public function division(): Option
    {
        return $this->totalBytes()->flatMap($this->divisionOf(...));
    }

    /**
     * How that much memory for Docker is divided; none where the machine is unknown.
     *
     * @param  int  $totalBytes
     * @return Option<MachineDivision>
     */
    public function divisionOf(int $totalBytes): Option
    {
        return $this->machine->cores()->map(static function (int $cores) use ($totalBytes): MachineDivision {
            $threads = min(2 * $cores, intdiv(2 * $totalBytes, self::GIGABYTE), self::THREADS_LIMIT);

            return new MachineDivision(
                $totalBytes,
                self::SERVICES_BYTES + max(self::THREADS_MINIMUM, $threads) * self::THREAD_BYTES,
                max(intdiv(self::GIGABYTE, 2), (int) ($totalBytes * self::FREE_PART)),
            );
        });
    }

    /**
     * What Docker may use when nobody chose it: nearly all of a server, and a part of somebody's own machine. Before
     * that machine reported its size, all that Docker has.
     *
     * @return Option<int>
     */
    public function calculatedTotalBytes(): Option
    {
        if ($this->isOnServer) {
            return $this->computerBytes()->map(self::serverBytes(...));
        }

        return $this->reports->totalBytes()->map(self::ownComputerBytes(...))->orElse($this->computerBytes());
    }

    /**
     * What Docker may use, never more than the machine Docker has.
     *
     * @return Option<int>
     */
    public function totalBytes(): Option
    {
        $wanted = $this->wantedTotalBytes();

        return $this->machine->memory()->map(
            static fn (MachineMemory $memory): int => min($memory->totalBytes, $wanted->getOrElse($memory->totalBytes)),
        );
    }

    /**
     * What Docker should have: what a user chose, up to all the machine has, or else what is calculated.
     *
     * @return Option<int>
     */
    public function wantedTotalBytes(): Option
    {
        $computer = $this->computerBytes();

        return $this->chosenBytes(self::TOTAL)
            ->map(static fn (int $chosen): int => min($chosen, $computer->getOrElse($chosen)))
            ->orElse($this->calculatedTotalBytes());
    }

    /**
     * What the machine of Docker was given. It is a little less than that, as its system keeps some.
     *
     * @return Option<int>
     */
    public function givenTotalBytes(): Option
    {
        return $this->machine->memory()->map(
            static fn (MachineMemory $memory): int => (int) ceil($memory->totalBytes / self::TOTAL_STEP_BYTES)
                * self::TOTAL_STEP_BYTES,
        );
    }

    /**
     * What can be chosen for Docker, from the least to the most, and the point past which little is left for other
     * programs. A server has no other programs, so there the calculated part is the most and nothing is too much.
     *
     * @return Option<TotalRange>
     */
    public function totalRange(): Option
    {
        return $this->computerBytes()->map(function (int $computer): TotalRange {
            $mostBytes = $this->calculatedTotalBytes()->getOrElse($computer);

            if ($this->isOnServer) {
                return new TotalRange(min(self::OWN_COMPUTER_BYTE_MINIMUM, $mostBytes), $mostBytes, new None());
            }

            return new TotalRange(
                max(
                    self::OWN_COMPUTER_BYTE_MINIMUM,
                    self::wholeSteps((int) ($computer * self::OWN_COMPUTER_PART_MINIMUM)),
                ),
                max($mostBytes, self::wholeSteps($computer - self::OWN_PROGRAMS_BYTES)),
                new Some((int) ($computer * self::OWN_COMPUTER_COMFORTABLE_PART)),
            );
        });
    }

    /**
     * What agents and their commands may use together: what a user chose, also when that is more than there is, or all
     * the journal's services leave them.
     *
     * @return Option<int>
     */
    public function agentBytes(): Option
    {
        return $this->division()->map(
            fn (MachineDivision $division): int => $this->chosenBytes(self::AGENT_MEMORY)
                ->getOrElse($division->agentBytes()),
        );
    }

    /**
     * The most one container may use that an agent starts on this machine: as much as all agents together, so it never
     * takes what the journal and other programs need. None on a server, whose agents work on machines of their own.
     *
     * @return Option<int>
     */
    public function containerBytes(): Option
    {
        if ($this->isOnServer) {
            return None::create();
        }

        return $this->agentBytes()->map(self::atLeastOneGigabyte(...));
    }

    /**
     * The memory of a container that needs a gigabyte to work at all.
     */
    private static function atLeastOneGigabyte(int $bytes): int
    {
        return max($bytes, self::GIGABYTE);
    }

    /**
     * How many processors one container of an agent may use: half of them, and always one, so an agent never takes the
     * whole machine; none where the machine is unknown.
     *
     * @return Option<int>
     */
    public function coresPerContainer(): Option
    {
        return $this->machine->cores()->map(static fn (int $cores): int => max(1, intdiv($cores, 2)));
    }

    /**
     * The limit of a container the journal starts for an agent, with everything the agent starts in it: some of the
     * processors, and as much memory as all agents together; none where the machine is unknown.
     *
     * @return Option<ContainerLimit>
     */
    public function limitPerContainer(): Option
    {
        return $this->coresPerContainer()->flatMap($this->limitOfCores(...));
    }

    /**
     * How many commands of agents run at once: one for every four processors, in at most half of the memory agents
     * have, and always one; none where the machine is unknown.
     *
     * @return Option<int>
     */
    public function commandsAtOnce(): Option
    {
        return $this->agentBytes()->flatMap($this->commandsWithin(...));
    }

    /**
     * How many commands run at once when agents have that much memory; none where the machine is unknown.
     *
     * @param  int  $agentBytes
     * @return Option<int>
     */
    public function commandsWithin(int $agentBytes): Option
    {
        return $this->machine->cores()->map(static function (int $cores) use ($agentBytes): int {
            $byCores = (int) ceil($cores / self::CORES_PER_COMMAND);
            $byMemory = intdiv($agentBytes, 2 * self::HEAVY_COMMAND_BYTES);

            return max(1, min($byCores, $byMemory));
        });
    }

    /**
     * How many agents in containers work at once: as many as fit beside the commands, and always three.
     */
    public function agentsAtOnce(): int
    {
        $unmeasured = $this->givenAgents ?: self::AGENTS_AT_ONCE_UNKNOWN;

        return $this->agentBytes()
            ->flatMap($this->agentsWithin(...))
            ->getOrElse($unmeasured);
    }

    /**
     * How many agents work at once when they have that much memory, or the number the installation gives; none where the
     * machine is unknown. Processors do not count, as an agent mostly waits for its model.
     *
     * @param  int  $agentBytes
     * @return Option<int>
     */
    public function agentsWithin(int $agentBytes): Option
    {
        return $this->commandsWithin($agentBytes)->map(function (int $commands) use ($agentBytes): int {
            if ($this->givenAgents > 0) {
                return $this->givenAgents;
            }

            $left = $agentBytes - $commands * self::HEAVY_COMMAND_BYTES;

            $connections = self::DATABASE_CONNECTIONS - self::SERVICE_CONNECTIONS;

            return max(self::AGENTS_MINIMUM, min($connections, intdiv($left, self::AGENT_BYTES)));
        });
    }

    /**
     * The memory a user chose for the setting; none while it is calculated.
     *
     * @param  string  $key
     * @return Option<int>
     */
    private function chosenBytes(string $key): Option
    {
        return $this->chosen->find($key)
            ->map(static fn (SettingValue $chosen): int => (int) $chosen->value * self::MEGABYTE);
    }

    /**
     * What Docker may use of a server with this much memory.
     */
    private static function serverBytes(int $totalBytes): int
    {
        return self::wholeSteps($totalBytes - max(self::GIGABYTE, (int) ($totalBytes * self::FREE_PART)));
    }

    /**
     * What Docker may use of somebody's own machine with this much memory.
     */
    private static function ownComputerBytes(int $totalBytes): int
    {
        $share = (int) ($totalBytes * self::OWN_COMPUTER_PART_LIMIT);

        return max(self::OWN_COMPUTER_BYTE_MINIMUM, self::wholeSteps($share));
    }

    /**
     * The memory rounded down to a whole step.
     */
    private static function wholeSteps(int $bytes): int
    {
        return $bytes - $bytes % self::TOTAL_STEP_BYTES;
    }

    /**
     * The limit with the processors, when the memory of the agents is known.
     *
     * @param  int  $cores
     * @return Option<ContainerLimit>
     */
    private function limitOfCores(int $cores): Option
    {
        return $this->agentBytes()->map(self::limitOfBytes(?, $cores));
    }

    /**
     * The limit of the memory, at least a gigabyte, with the processors.
     */
    private static function limitOfBytes(int $bytes, int $cores): ContainerLimit
    {
        return ContainerLimit::ofBytes($cores, max($bytes, self::GIGABYTE));
    }
}
