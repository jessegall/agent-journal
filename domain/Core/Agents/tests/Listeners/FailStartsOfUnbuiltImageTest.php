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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(FailStartsOfUnbuiltImage::class)]
final class FailStartsOfUnbuiltImageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsStarts;

    #[WritesRecords('a start left behind by an agent that is gone, as older versions did')]
    public function test_a_start_of_a_deleted_agent_does_not_hold_up_the_ones_behind_it(): void
    {
        Queue::fake();

        $gone = $this->agentStartingAt(StartStep::BuildImage, $this->actor());
        $agent = $this->agentStartingAt(StartStep::BuildImage, $this->actor());

        $this->domain(InboxesApi::class)->send($this->startOf($agent)->inbox_id, 'Run the tests');

        DB::table('agents')->where('actor_id', $gone->actorId)->delete();

        event(new DriverImageBuildFailed(ClaudeAccountProvider::KEY, 'tar: broken'));

        $this->assertSame('tar: broken', $this->startOf($agent)->failure->get()->output->get());
    }

    public function test_a_start_fails_with_the_build_of_its_own_provider_and_keeps_its_message(): void
    {
        Queue::fake();

        $agent = $this->agentStartingAt(StartStep::BuildImage, $this->actor());
        $start = $this->startOf($agent);
        $this->seedFinishedStarts($start->inbox_id);
        $message = $this->domain(InboxesApi::class)->send($start->inbox_id, 'Run the tests');

        event(new DriverImageBuildFailed(CodexAccountProvider::KEY, 'tar: broken'));

        $this->assertSame(AgentStartStatus::Running, $this->startOf($agent)->status);

        $failed = new DriverImageBuildFailed(ClaudeAccountProvider::KEY, 'tar: broken');
        $read = $this->recordsReadFrom('agent_starts', static fn () => event($failed));

        $this->assertLessThanOrEqual(10, $read);
        $this->assertSame('tar: broken', $this->startOf($agent)->failure->get()->output->get());
        $this->assertSame([$message->id], TurnDelivery::query()->waiting()->sole()->message_ids);
    }
}
