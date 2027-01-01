<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Integrations\Commands\AllowIntegrationChange\AllowIntegrationChangeCommand;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\Events\IntegrationChangeFinished;
use Domain\Integrations\Jobs\FinishLostIntegrationChange;
use Domain\Integrations\Jobs\SendIntegrationChange;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishLostIntegrationChange::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class FinishLostIntegrationChangeTest extends EngineTestCase
{
    use SeedsChanges;

    /**
     * Whether each message written was written for a user.
     *
     * @var list<bool>
     */
    private array $standIns = [];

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

    public function test_the_outcome_of_a_lost_change_is_not_written_by_the_user_themselves(): void
    {
        $change = $this->preparedChange();

        Queue::fake([SendIntegrationChange::class]);

        $this->dispatch(new AllowIntegrationChangeCommand($change->id));
        $this->travel(6)->minutes();
        Event::listen(MessageCreated::class, $this->noteStandIn(...));
        $this->endLost();

        $this->assertSame([true], $this->standIns);
    }

    private function endLost(): void
    {
        $this->app->call([new FinishLostIntegrationChange(), 'handle']);
    }

    /**
     * Notes whether a message was written in the name of a user who did not write it.
     */
    private function noteStandIn(MessageCreated $event): void
    {
        $this->standIns[] = $event->isStandIn;
    }
}
