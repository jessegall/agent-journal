<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\FinishIntegrationChange\FinishIntegrationChangeCommand;
use Domain\Integrations\Data\FinishIntegrationChangeData;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(FinishIntegrationChangeCommand::class)]
final class FinishIntegrationChangeTest extends EngineTestCase
{
    use SeedsChanges;

    public function test_a_change_that_was_never_allowed_gets_no_outcome(): void
    {
        $change = $this->preparedChange();

        $this->dispatch(
            new FinishIntegrationChangeCommand(
                $change->id,
                FinishIntegrationChangeData::new(IntegrationChangeStatus::Sent, 'done'),
            ),
        );

        $this->assertSame(IntegrationChangeStatus::Waiting, $change->fresh()->status);
        $this->assertTrue($change->fresh()->output->isEmpty());
    }
}
