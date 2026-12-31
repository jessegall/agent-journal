<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\MoveProjectBranch\MoveProjectBranchCommand;
use Domain\Projects\Data\MoveProjectBranchData;
use Domain\Projects\Events\ProjectBranchMoveAnswered;
use Domain\Projects\Jobs\MoveProjectBranch;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveProjectBranchCommand::class)]
final class MoveProjectBranchTest extends EngineTestCase
{
    use SeedsStorage;

    private const string FROM = '0123456789abcdef0123456789abcdef01234567';

    private const string TO = '89abcdef0123456789abcdef0123456789abcdef';

    public function test_the_move_waits_in_the_queue_under_the_id_given_back(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Queue::fake([MoveProjectBranch::class]);
        $this->recordEvents();

        $data = MoveProjectBranchData::new('main', self::FROM, self::TO);
        $moveId = $this->dispatch(new MoveProjectBranchCommand($project->id, $data));

        Queue::assertPushed(
            MoveProjectBranch::class,
            static fn (MoveProjectBranch $job): bool => $job->moveId === $moveId && $job->projectId === $project->id,
        );
        $this->assertNotRaised(ProjectBranchMoveAnswered::class);
    }

    public function test_only_whole_commit_ids_and_no_option_as_a_branch_are_taken(): void
    {
        $this->assertThrows(
            static fn (): mixed => MoveProjectBranchData::new('main', 'HEAD', self::TO),
            ValidationException::class,
        );
        $this->assertThrows(
            static fn (): mixed => MoveProjectBranchData::new('--all', self::FROM, self::TO),
            ValidationException::class,
        );
    }
}
