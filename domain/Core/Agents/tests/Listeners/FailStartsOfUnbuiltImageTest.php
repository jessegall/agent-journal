<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\Events\DriverImageBuildFailed;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Listeners\FailStartsOfUnbuiltImage;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(FailStartsOfUnbuiltImage::class)]
final class FailStartsOfUnbuiltImageTest extends EngineTestCase
{
    use SeedsStarts;

    public function test_a_start_fails_with_the_build_of_its_own_provider_and_keeps_its_message(): void
    {
        Queue::fake();

        $agent = $this->agentStartingAt(StartStep::BuildImage, $this->actor());
        $message = $this->domain(InboxesApi::class)->send($this->startOf($agent)->inbox_id, 'Run the tests');

        event(new DriverImageBuildFailed(CodexAccountProvider::KEY, 'tar: broken'));

        $this->assertSame(AgentStartStatus::Running, $this->startOf($agent)->status);

        event(new DriverImageBuildFailed(ClaudeAccountProvider::KEY, 'tar: broken'));

        $this->assertSame('tar: broken', $this->startOf($agent)->failure->get()->output->get());
        $this->assertSame([$message->id], TurnDelivery::query()->waiting()->sole()->message_ids);
    }
}
