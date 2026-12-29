<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Carbon\CarbonImmutable;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\ClaimTaskWaits\ClaimTaskWaitsCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ClaimTaskWaitsCommand::class)]
final class ClaimTaskWaitsTest extends EngineTestCase
{
    use SeedsOnlineAgents;

    public function test_only_the_first_of_two_that_read_a_wait_claims_it(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $taskId = $this->taskFor($user)->id;
        $otherId = $this->taskFor($user, 'First this')->id;
        $block = BlockTaskData::new('Waits.', waitsFor: ["task:{$otherId}"]);
        $this->dispatch(new BlockTaskCommand($taskId, $block));
        $wait = DB::table('task_waits')->where('task_id', $taskId)->first();
        $seenAt = [$wait->id => CarbonImmutable::parse($wait->updated_at)];

        $first = $this->dispatch(new ClaimTaskWaitsCommand($seenAt));
        $second = $this->dispatch(new ClaimTaskWaitsCommand($seenAt));

        $this->assertSame([$wait->id], $first);
        $this->assertSame([], $second);
        $this->assertGreaterThan($wait->updated_at, DB::table('task_waits')->where('id', $wait->id)->value('updated_at'));
    }
}
