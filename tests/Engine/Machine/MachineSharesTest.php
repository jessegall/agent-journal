<?php

declare(strict_types=1);

namespace Tests\Engine\Machine;

use App\Engine\Machine\Dto\ReportedMemory;
use App\Engine\Machine\MachineReader;
use App\Engine\Machine\MachineShares;
use App\Engine\Machine\ReportedMemoryCache;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[TestSubject(MachineShares::class)]
final class MachineSharesTest extends EngineTestCase
{
    use WritesMachineFiles;

    #[TestWith([8, 4, 8, 1])]
    #[TestWith([16, 8, 8, 1])]
    #[TestWith([24, 14, 8, 2])]
    #[TestWith([64, 32, 12, 3])]
    public function test_commands_at_once_on_an_own_computer_follow_from_its_part_for_docker(
        int $computer,
        int $docker,
        int $cores,
        int $commands,
    ): void {
        $this->writeMachine($docker, $docker, $cores);

        $reports = $this->app->make(ReportedMemoryCache::class);
        $reports->record('actor', new ReportedMemory($computer * MachineShares::GIGABYTE, isShort: false));

        $this->assertSame($commands, $this->app->make(MachineShares::class)->commandsAtOnce()->get());
    }

    #[TestWith([8, 4, 1])]
    #[TestWith([16, 8, 2])]
    #[TestWith([64, 16, 4])]
    #[TestWith([2, 1, 1])]
    public function test_commands_at_once_on_a_server_follow_from_nearly_all_it_has(
        int $memory,
        int $cores,
        int $commands,
    ): void {
        config(['journal.on_server' => true]);
        $this->writeMachine($memory, $memory, $cores);

        $this->assertSame($commands, $this->app->make(MachineShares::class)->commandsAtOnce()->get());
    }

    #[TestWith([8, 4, 3])]
    #[TestWith([16, 8, 3])]
    #[TestWith([24, 8, 4])]
    #[TestWith([64, 12, 21])]
    #[TestWith([288, 32, 123])]
    public function test_agents_at_once_fit_beside_the_commands_in_the_part_of_the_computer_for_docker(
        int $computer,
        int $cores,
        int $agents,
    ): void {
        $this->writeOwnComputer($computer, $cores);

        $this->assertSame($agents, $this->app->make(MachineShares::class)->agentsAtOnce());
    }

    public function test_one_container_gets_at_most_what_all_agents_have_and_nothing_is_said_on_a_server(): void
    {
        $this->writeOwnComputer(24, cores: 8);

        $shares = $this->app->make(MachineShares::class);

        $this->assertSame($shares->agentBytes()->get(), $shares->containerBytes()->get());

        config(['journal.on_server' => true]);
        $this->forgetSharedServices();

        $this->assertTrue($this->app->make(MachineShares::class)->containerBytes()->isEmpty());
    }

    #[TestWith([1, 1])]
    #[TestWith([2, 1])]
    #[TestWith([9, 4])]
    public function test_a_container_of_an_agent_gets_half_of_the_processors_and_the_memory_for_agents(
        int $cores,
        int $given,
    ): void {
        $this->writeOwnComputer(24, $cores);

        $shares = $this->app->make(MachineShares::class);
        $limit = $shares->limitPerContainer()->get();

        $this->assertSame($given * 1_000_000_000, $limit->nanoCpus);
        $this->assertSame($shares->agentBytes()->get(), $limit->memoryBytes);
    }

    public function test_what_can_be_chosen_for_docker_leaves_an_own_computer_its_other_programs(): void
    {
        $this->writeOwnComputer(24, cores: 8);

        $range = $this->app->make(MachineShares::class)->totalRange()->get();

        $this->assertSame(6 * MachineShares::GIGABYTE, $range->leastBytes);
        $this->assertSame(20 * MachineShares::GIGABYTE, $range->mostBytes);
        $this->assertSame(16 * MachineShares::GIGABYTE, $range->comfortableBytes->get());
    }

    public function test_a_server_cannot_get_more_than_is_calculated_and_has_no_other_programs(): void
    {
        config(['journal.on_server' => true]);
        $this->writeMachine(8, 8, 4);

        $shares = $this->app->make(MachineShares::class);
        $range = $shares->totalRange()->get();

        $this->assertSame($shares->calculatedTotalBytes()->get(), $range->mostBytes);
        $this->assertSame(7 * MachineShares::GIGABYTE, $range->mostBytes);
        $this->assertTrue($range->comfortableBytes->isEmpty());
    }

    public function test_a_chosen_part_for_agents_lowers_the_numbers_at_once(): void
    {
        $this->writeOwnComputer(24, cores: 8);
        $this->dispatch(new UpdateSettingCommand(MachineShares::AGENT_MEMORY, 3072));

        $shares = $this->app->make(MachineShares::class);

        $this->assertSame(3 * MachineShares::GIGABYTE, $shares->agentBytes()->get());
        $this->assertSame(1, $shares->commandsAtOnce()->get());
        $this->assertSame(3, $shares->agentsAtOnce());
    }

    public function test_a_choice_past_what_is_advised_counts_and_docker_never_wants_more_than_the_computer_has(): void
    {
        $this->writeOwnComputer(24, cores: 8);
        $this->dispatch(new UpdateSettingCommand(MachineShares::AGENT_MEMORY, 64 * 1024));
        $this->dispatch(new UpdateSettingCommand(MachineShares::TOTAL, 64 * 1024));

        $shares = $this->app->make(MachineShares::class);

        $this->assertSame(64 * MachineShares::GIGABYTE, $shares->agentBytes()->get());
        $this->assertSame(24 * MachineShares::GIGABYTE, $shares->wantedTotalBytes()->get());
    }

    public function test_a_number_of_agents_the_installation_gives_wins_over_the_machine(): void
    {
        config(['journal.turns.most' => 6]);
        $this->writeOwnComputer(8, cores: 4);

        $this->assertSame(6, $this->app->make(MachineShares::class)->agentsAtOnce());
    }

    /**
     * Somebody's own computer with this much memory, on which Docker has the part that is calculated for it.
     */
    private function writeOwnComputer(int $gigabytes, int $cores): void
    {
        $docker = max(4, intdiv(5 * $gigabytes, 12));

        $this->writeMachine($docker, $docker, $cores);

        $reports = $this->app->make(ReportedMemoryCache::class);
        $reports->record('actor', new ReportedMemory($gigabytes * MachineShares::GIGABYTE, isShort: false));
    }

    public function test_a_system_that_tells_nothing_about_itself_gives_no_number(): void
    {
        config(['journal.machine_folder' => '/nowhere']);

        $this->assertTrue($this->app->make(MachineShares::class)->commandsAtOnce()->isEmpty());
        $this->assertTrue($this->app->make(MachineReader::class)->memory()->isEmpty());
    }
}
