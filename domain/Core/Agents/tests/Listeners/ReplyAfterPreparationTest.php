<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\Events\DriverImagePublished;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Listeners\ReplyAfterPreparation;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ReplyAfterPreparation::class)]
final class ReplyAfterPreparationTest extends EngineTestCase
{
    use SeedsStarts;

    public function test_only_an_agent_that_waits_for_something_to_be_made_is_tried_at_once(): void
    {
        Queue::fake();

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
}
