<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Drivers\Contracts\StartPreparationEvent;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverImagePublished;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Events\AgentWorkArrived;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Listeners\ReplyAfterPreparation;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReplyAfterPreparation::class)]
final class ReplyAfterPreparationTest extends EngineTestCase
{
    use SeedsStarts;

    public function test_only_an_agent_that_waits_for_something_to_be_made_is_tried_at_once(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $user = $this->actor();
        $waiting = $this->agentStartingAt(StartStep::BuildImage, $user);
        $starting = $this->agentStartingAt(StartStep::StartDriver, $user);

        foreach ([$waiting, $starting] as $agent) {
            $this->domain(InboxesApi::class)->send($this->startOf($agent)->inbox_id, 'Run the tests');
        }

        event(new DriverImagePublished('image'));

        $early = Queue::pushed(ReplyToMessage::class, static fn (ReplyToMessage $reply): bool => $reply->isEarly);

        $this->assertSame([$waiting->actorId()], $early->pluck('actorId')->all());
    }

    public function test_a_copy_that_is_ready_wakes_the_agent_it_is_for_and_no_other(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $user = $this->actor();
        $agents = array_map(fn (): AgentResource => $this->agentStartingAt(StartStep::CopyProject, $user), range(1, 3));

        foreach ($agents as $agent) {
            $this->domain(InboxesApi::class)->send($this->startOf($agent)->inbox_id, 'Run the tests');
        }

        event(self::copyFor($agents[1]->actorId()));

        $early = Queue::pushed(ReplyToMessage::class, static fn (ReplyToMessage $reply): bool => $reply->isEarly);

        $this->assertSame([$agents[1]->actorId()], $early->pluck('actorId')->all());
    }

    public function test_news_alone_starts_the_agent_once_what_it_waits_for_is_ready(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $agent = $this->agentStartingAt(StartStep::CopyProject, $this->actor());
        $notice = TextNotice::of($agent->actorId(), $this->startOf($agent)->inbox_id, 'Your command ended.');

        event(AgentWorkArrived::ofNotice($notice, startsAgent: true));

        $started = Queue::pushed(StartWithNotice::class)->count();

        event(self::copyFor($agent->actorId()));

        $this->assertSame($started + 1, Queue::pushed(StartWithNotice::class)->count());
        $this->assertSame($notice->source(), Queue::pushed(StartWithNotice::class)->last()->source);
    }

    /**
     * The event of a copy of the project that is ready for the actor.
     */
    private static function copyFor(string $actorId): StartPreparationEvent
    {
        return new readonly class($actorId) implements StartPreparationEvent
        {
            public function __construct(private string $actorId) {}

            /**
             * {@inheritDoc}
             */
            #[Override]
            public function preparedStep(): Option
            {
                return new Some(StartStep::CopyProject);
            }

            /**
             * {@inheritDoc}
             */
            #[Override]
            public function preparedFor(): Option
            {
                return new Some($this->actorId);
            }
        };
    }
}
