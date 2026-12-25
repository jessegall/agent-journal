<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;
use Domain\Core\Agents\Commands\RetireSubagent\RetireSubagentCommand;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RetireSubagentCommand::class)]
final class RetireSubagentTest extends EngineTestCase
{
    use SeedsAssignments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_a_subagent_goes_once_its_work_is_over_and_never_before(): void
    {
        [, $child, $inboxId] = $this->assignedFamily();
        $retire = new RetireSubagentCommand($child->id);

        $this->assertThrows(fn () => $this->dispatch($retire), CleanUpRefused::class);

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));

        $this->assertTrue($this->dispatch($retire)->isDismissed);
    }
}
