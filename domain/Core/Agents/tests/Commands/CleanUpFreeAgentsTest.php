<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Core\Agents\Commands\CleanUpFreeAgents\CleanUpFreeAgentsCommand;
use Domain\Core\Agents\Jobs\FreeAgentRetirement;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CleanUpFreeAgentsCommand::class)]
final class CleanUpFreeAgentsTest extends EngineTestCase
{
    public function test_a_press_on_the_page_of_copies_starts_the_clean_up(): void
    {
        $this->actingOwner();

        Bus::fake([FreeAgentRetirement::class]);

        $this->post(ReaderActionAddress::withoutRecord(CleanUpFreeAgentsCommand::class))->assertRedirect();

        Bus::assertDispatched(FreeAgentRetirement::class);
    }
}
