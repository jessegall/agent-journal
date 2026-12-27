<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\DeleteOutdatedIntegrationChange\DeleteOutdatedIntegrationChangeCommand;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteOutdatedIntegrationChangeCommand::class)]
final class DeleteOutdatedIntegrationChangeTest extends EngineTestCase
{
    use SeedsChanges;

    public function test_a_change_goes_a_day_after_it_was_last_touched_and_not_before(): void
    {
        $command = new DeleteOutdatedIntegrationChangeCommand($this->preparedChange()->id);

        $this->travel(23)->hours();
        $this->assertFalse($this->dispatch($command));
        $this->assertSame(1, IntegrationChange::query()->count());

        $this->travel(2)->hours();
        $this->assertTrue($this->dispatch($command));
        $this->assertSame(0, IntegrationChange::query()->count());
    }
}
