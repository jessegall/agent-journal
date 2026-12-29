<?php

declare(strict_types=1);

namespace Tests\Engine\Machine;

use App\Engine\Machine\Commands\ApplyResources\ApplyResourcesCommand;
use App\Engine\Machine\Events\ResourcesApplied;
use App\Engine\Machine\MachineShares;
use App\Engine\Options\Some;
use App\Engine\Settings\StoredSettingValues;
use App\Engine\Shell\ProcessQueue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ApplyResourcesCommand::class)]
final class ApplyResourcesTest extends EngineTestCase
{
    public function test_what_is_chosen_is_kept_and_what_is_left_out_goes_back_to_what_the_journal_works_out(): void
    {
        $this->actingOwner();

        $settings = $this->app->make(StoredSettingValues::class);

        $this->dispatch(new ApplyResourcesCommand(
            waitsForProcessor: false,
            agentsAtOnce: new Some(3),
            commandsAtOnce: new Some(2),
        ));

        $this->assertSame(3, $settings->find(MachineShares::AGENTS_AT_ONCE)->get()->value);
        $this->assertSame(2, $settings->find(ProcessQueue::LIMIT)->get()->value);
        $this->assertFalse($settings->find(ProcessQueue::WAITS_FOR_PROCESSOR)->get()->value);

        $this->recordEvents();
        $this->dispatch(new ApplyResourcesCommand(agentsAtOnce: new Some(4)));

        $this->assertSame(4, $settings->find(MachineShares::AGENTS_AT_ONCE)->get()->value);
        $this->assertTrue($settings->find(ProcessQueue::LIMIT)->isEmpty());
        $this->assertTrue($settings->find(ProcessQueue::WAITS_FOR_PROCESSOR)->isEmpty());
        $this->assertRaised(ResourcesApplied::class);
    }
}
