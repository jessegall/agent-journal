<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Jobs\DoneAgentRetirement;
use Domain\Core\Agents\Jobs\FreeAgentRetirement;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DoneAgentRetirement::class)]
final class DoneAgentRetirementTest extends EngineTestCase
{
    use SeedsAssignments;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_a_child_goes_an_hour_after_its_agent_read_the_report(): void
    {
        [$parent, $child, $inboxId, $reportId] = $this->reportedFamily();

        $this->travel(61)->minutes();
        $this->assertStays($child);

        $this->read($parent, $inboxId, $reportId);
        $this->assertGoes($child);
    }

    public function test_one_that_reported_lately_or_got_new_work_stays(): void
    {
        [$parent, $child, $inboxId, $reportId] = $this->reportedFamily();

        $this->read($parent, $inboxId, $reportId);
        $this->travel(59)->minutes();
        $this->assertStays($child);

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'One route is missing.'));
        $this->travel(61)->minutes();
        $this->assertStays($child);
    }

    public function test_one_that_is_kept_or_has_a_child_itself_stays(): void
    {
        [$parent, $child, $inboxId, $reportId] = $this->reportedFamily();

        $this->read($parent, $inboxId, $reportId);
        $this->travel(61)->minutes();

        $this->dispatch(new UpdateAgentCommand($child->id, UpdateAgentData::new(isKept: true)));
        $this->assertStays($child);

        $this->dispatch(new UpdateAgentCommand($child->id, UpdateAgentData::new(isKept: false)));

        $grandchild = $this->childOf($child);

        $this->assertStays($child);

        $this->dismissAfterReport($grandchild);
        $this->assertGoes($child);
    }

    public function test_an_agent_nobody_gave_work_stays_with_its_chat_however_long_it_is_quiet(): void
    {
        $user = $this->actor();
        $agent = Agent::query()->where('actor_id', $this->agentActor()->actorId())->sole();
        $chat = $this->inboxWith($user, $agent);

        $this->travel(1)->years();

        $this->app->call([new DoneAgentRetirement(), 'handle']);
        $this->app->call([new FreeAgentRetirement(), 'handle']);

        $this->assertFalse($agent->fresh()->is_dismissed);
        $this->assertFalse(Inbox::query()->findOrFail($chat->id)->is_archived);
    }

    public function test_with_the_setting_at_zero_none_goes(): void
    {
        [$parent, $child, $inboxId, $reportId] = $this->reportedFamily();

        $this->read($parent, $inboxId, $reportId);
        $this->travel(2)->days();

        $this->dispatch(new UpdateSettingCommand(DoneAgentRetirement::QUIET_MINUTES, 0));
        $this->assertStays($child);
    }

    /**
     * A parent and its child agent that wrote its report, with the ids of their inbox and of the report.
     *
     * @return array{AgentResource, AgentResource, string, string}
     */
    private function reportedFamily(): array
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $reportId = $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));

        return [$parent, $child, $inboxId, $reportId];
    }

    private function read(Actor $reader, string $inboxId, string $messageId): void
    {
        $this->asActor($reader, fn () => $this->dispatch(new ReadMessagesCommand([$inboxId], [$messageId => 1])));
    }

    private function assertStays(AgentResource $child): void
    {
        $this->assertFalse($this->isDismissedAfterRound($child));
    }

    private function assertGoes(AgentResource $child): void
    {
        $this->assertTrue($this->isDismissedAfterRound($child));
    }

    /**
     * Whether the child agent is out of the lists once the journal looked for those that are done.
     */
    private function isDismissedAfterRound(AgentResource $child): bool
    {
        $this->app->call([new DoneAgentRetirement(), 'handle']);

        return Agent::query()->findOrFail($child->id)->is_dismissed;
    }
}
