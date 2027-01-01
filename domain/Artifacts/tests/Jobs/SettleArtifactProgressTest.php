<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use Domain\Artifacts\Jobs\SettleArtifactProgress;
use Domain\Artifacts\Tests\Support\MarksScreens;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Queue;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SettleArtifactProgress::class)]
final class SettleArtifactProgressTest extends EngineTestCase
{
    use MarksScreens;
    use SeedsInbox;
    use StartsBackgroundProcesses;

    public function test_the_mark_ends_only_once_no_turn_and_no_command_of_the_agent_runs(): void
    {
        [$agent, $id] = $this->markedArtifact();
        $inboxId = $this->openInbox('Talk', [$agent])->id;
        $process = $this->backgroundProcessOf($agent, $inboxId, 'tests', 'npm test');

        $this->settle($agent->actorId());

        $this->assertTrue($this->isWorkedOn($id), 'The turn goes on.');

        $this->endTurnsOf($agent);
        $this->settle($agent->actorId());

        $this->assertTrue($this->isWorkedOn($id), 'A command it started still runs.');

        Queue::fake([DeliverNotice::class]);

        $this->finishProcess($process, 0);

        $this->assertFalse($this->isWorkedOn($id));
    }

    public function test_the_mark_of_another_agent_stays(): void
    {
        [, $id] = $this->markedArtifact();

        $this->settle($this->agentActor()->actorId());

        $this->assertTrue($this->isWorkedOn($id));
    }

    private function settle(string $actorId): void
    {
        $this->app->call([new SettleArtifactProgress($actorId), 'handle']);
    }
}
