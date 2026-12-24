<?php

declare(strict_types=1);

namespace Tests\Engine\Machine;

use App\Engine\Machine\Dto\ReportedMemory;
use App\Engine\Machine\MachineReader;
use App\Engine\Machine\MachineShares;
use App\Engine\Machine\ReportedMemoryCache;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[Tests(MachineShares::class)]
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

    public function test_a_system_that_tells_nothing_about_itself_gives_no_number(): void
    {
        config(['journal.machine_folder' => '/nowhere']);

        $this->assertTrue($this->app->make(MachineShares::class)->commandsAtOnce()->isEmpty());
        $this->assertTrue($this->app->make(MachineReader::class)->memory()->isEmpty());
    }
}
