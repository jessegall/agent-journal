<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Jobs\DoneSubagentRetirement;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(DoneSubagentRetirement::class)]
final class DoneSubagentRetirementTest extends EngineTestCase
{
    use SeedsAssignments;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_a_subagent_goes_an_hour_after_its_agent_read_the_report(): void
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

    public function test_one_that_is_kept_or_has_a_subagent_itself_stays(): void
    {
        [$parent, $child, $inboxId, $reportId] = $this->reportedFamily();

        $this->read($parent, $inboxId, $reportId);
        $this->travel(61)->minutes();

        $agent = Agent::query()->whereKey($child->id);

        $agent->clone()->update(['is_kept' => true]);
        $this->assertStays($child);

        $agent->clone()->update(['is_kept' => false]);

        $grandchild = $this->childOf($child);

        $this->assertStays($child);

        Agent::query()->whereKey($grandchild->id)->update(['is_dismissed' => true]);
        $this->assertGoes($child);
    }

    public function test_with_the_setting_at_zero_none_goes(): void
    {
        [$parent, $child, $inboxId, $reportId] = $this->reportedFamily();

        $this->read($parent, $inboxId, $reportId);
        $this->travel(2)->days();

        $this->dispatch(new UpdateSettingCommand(DoneSubagentRetirement::QUIET_MINUTES, 0));
        $this->assertStays($child);
    }

    /**
     * A parent and its subagent that wrote its report, with the ids of their inbox and of the report.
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

    private function assertStays(AgentResource $subagent): void
    {
        $this->assertFalse($this->isDismissedAfterRound($subagent));
    }

    private function assertGoes(AgentResource $subagent): void
    {
        $this->assertTrue($this->isDismissedAfterRound($subagent));
    }

    /**
     * Whether the subagent is out of the lists once the journal looked for those that are done.
     */
    private function isDismissedAfterRound(AgentResource $subagent): bool
    {
        $this->app->call([new DoneSubagentRetirement(), 'handle']);

        return Agent::query()->findOrFail($subagent->id)->is_dismissed;
    }
}
