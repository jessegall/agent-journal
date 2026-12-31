<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Projects\Commands\MoveProjectBranch\MoveProjectBranchCommand;
use Domain\Projects\Data\MoveProjectBranchData;
use Domain\Projects\Enums\BranchMoveOutcome;
use Domain\Projects\Events\ProjectBranchMoveAnswered;
use Domain\Projects\Jobs\MoveProjectBranch;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\PlaysFolderMachine;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveProjectBranch::class)]
final class MoveProjectBranchTest extends EngineTestCase
{
    use PlaysFolderMachine;
    use SeedsStorage;

    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    /**
     * @var list<ProjectBranchMoveAnswered>
     */
    private array $answers = [];

    #[TestWith(['move moved', BranchMoveOutcome::Moved])]
    #[TestWith(['move loose', BranchMoveOutcome::LooseChanges])]
    #[TestWith(['fatal: broken', BranchMoveOutcome::Failed])]
    public function test_files_on_the_server_are_moved_in_a_container_without_a_network(
        string $printed,
        BranchMoveOutcome $outcome,
    ): void {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $docker->output = "{$printed}\n";

        $this->move($project, self::COMMIT, self::COMMIT);

        $this->assertSame($outcome, $this->answers[0]->outcome);
        $this->assertSame('move', $docker->startedContainers[0]->environment->valueOf('MODE')->get());
        $this->assertSame('main', $docker->startedContainers[0]->environment->valueOf('BRANCH')->get());
    }

    public function test_the_users_machine_moves_the_branch_and_its_files_from_the_expected_commit_alone(): void
    {
        [$project] = $this->agentOnMachine();

        $this->git('init', '--quiet', '--initial-branch=main');

        $first = $this->commit('one');
        $second = $this->commit('two');

        $this->git('reset', '--quiet', '--hard', $first);

        $this->move($project, $second, $second);
        $this->move($project, $first, $second);
        $this->move($project, $first, $first);

        $outcomes = array_column($this->answers, 'outcome');

        $this->assertSame(
            [BranchMoveOutcome::ChangedSince, BranchMoveOutcome::Moved, BranchMoveOutcome::ChangedSince],
            $outcomes,
        );
        $this->assertSame($second, $this->git('rev-parse', 'main'));
        $this->assertStringEqualsFile("{$this->machineFolder}/file", 'two');
    }

    public function test_a_project_nobody_can_reach_answers_that_nothing_was_done(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());

        $this->travel(1)->hours();

        $this->move($project, self::COMMIT, self::COMMIT);

        $this->assertSame(BranchMoveOutcome::Unreachable, $this->answers[0]->outcome);
    }

    /**
     * Asks for the move of the main branch, which the queue of the test runs at once.
     */
    private function move(Project $project, string $from, string $to): void
    {
        if ($this->answers === []) {
            Event::listen(function (ProjectBranchMoveAnswered $answer): void {
                $this->answers[] = $answer;
            });
        }

        $this->dispatch(new MoveProjectBranchCommand($project->id, MoveProjectBranchData::new('main', $from, $to)));
    }

    /**
     * Writes the text in the file of the machine's folder and commits it, and gives the commit.
     */
    private function commit(string $text): string
    {
        file_put_contents("{$this->machineFolder}/file", $text);

        $this->git('add', 'file');
        $this->git('-c', 'user.name=Test', '-c', 'user.email=test@example.com', 'commit', '--quiet', '-m', $text);

        return $this->git('rev-parse', 'HEAD');
    }

    /**
     * What Git printed in the machine's folder.
     */
    private function git(string ...$arguments): string
    {
        return trim(Process::path($this->machineFolder)->run(['git', ...$arguments])->throw()->output());
    }
}
