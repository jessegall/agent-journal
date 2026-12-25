<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Core\Agents\Commands\CleanUpFreeSubagents\CleanUpFreeSubagentsCommand;
use Domain\Core\Agents\Jobs\FreeSubagentRetirement;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CleanUpFreeSubagentsCommand::class)]
final class CleanUpFreeSubagentsTest extends EngineTestCase
{
    public function test_a_press_on_the_page_of_copies_starts_the_clean_up(): void
    {
        $this->actingOwner();

        Bus::fake([FreeSubagentRetirement::class]);

        $this->post(ReaderActionAddress::withoutRecord(CleanUpFreeSubagentsCommand::class))->assertRedirect();

        Bus::assertDispatched(FreeSubagentRetirement::class);
    }
}
