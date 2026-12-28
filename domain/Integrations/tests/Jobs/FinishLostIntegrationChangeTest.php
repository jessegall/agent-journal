<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Integrations\Commands\AllowIntegrationChange\AllowIntegrationChangeCommand;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\Events\IntegrationChangeFinished;
use Domain\Integrations\Jobs\FinishLostIntegrationChange;
use Domain\Integrations\Jobs\SendIntegrationChange;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishLostIntegrationChange::class)]
final class FinishLostIntegrationChangeTest extends EngineTestCase
{
    use SeedsChanges;

    public function test_an_allowed_change_whose_worker_was_lost_ends_as_unknown_and_its_agent_is_told(): void
    {
        Http::fake();

        $change = $this->preparedChange();

        Queue::fake([SendIntegrationChange::class]);

        $this->dispatch(new AllowIntegrationChangeCommand($change->id));
        $this->endLost();

        $meanwhile = $change->fresh()->status;

        $this->travel(6)->minutes();
        $this->recordEvents();
        $this->endLost();

        $this->assertSame(IntegrationChangeStatus::Sending, $meanwhile);
        $this->assertSame(IntegrationChangeStatus::Unknown, $change->fresh()->status);

        $this->assertRaised(IntegrationChangeFinished::class);

        // The job that comes after all sends nothing any more.
        $this->app->call([new SendIntegrationChange($change->id), 'handle']);

        Http::assertNothingSent();
    }

    private function endLost(): void
    {
        new FinishLostIntegrationChange()->handle($this->app->make(CommandBus::class));
    }
}
