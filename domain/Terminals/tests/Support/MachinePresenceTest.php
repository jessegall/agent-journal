<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use Domain\Terminals\Support\MachinePresence;
use Illuminate\Contracts\Cache\Repository;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MachinePresence::class)]
final class MachinePresenceTest extends EngineTestCase
{
    public function test_a_machine_is_there_while_one_of_its_programs_asks_and_for_a_minute_after(): void
    {
        $presence = $this->app->make(MachinePresence::class);

        $this->assertFalse($presence->isHere('a-machine'));

        $presence->note('a-machine');
        $this->assertTrue($presence->isHere('a-machine'));

        $this->travel(61)->seconds();
        $this->assertFalse($presence->isHere('a-machine'));
    }

    public function test_it_reads_the_time_a_store_gives_back_as_text(): void
    {
        $presence = $this->app->make(MachinePresence::class);
        $cache = $this->app->make(Repository::class);

        $presence->note('a-machine');
        $key = 'terminals.machine-asked.a-machine';
        $cache->put($key, (string) $cache->get($key), 60);

        $presence->note('a-machine');

        $this->assertTrue($presence->isHere('a-machine'));
    }
}
