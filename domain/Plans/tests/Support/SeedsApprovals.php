<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Support;

use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Models\User;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\Contracts\PlanContract;
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\Dto\ApprovedAhead;
use Domain\Plans\Dto\PlannedPhase;
use Domain\Plans\Dto\PlannedTask;
use Domain\Plans\Enums\PlanApproval;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use PHPUnit\Framework\Assert;
use Throwable;

/**
 * Seeds a user, an agent of that user, a record of that agent and the yeses given about it.
 */
trait SeedsApprovals
{
    use SeedsAccounts;

    private Actor $user;

    private Actor $agent;

    /**
     * Signs in a user with an agent, and gives a record of that agent: a plan it wrote.
     */
    private function record(): RecordReference
    {
        $this->user = $this->actor();
        $this->agent = $this->agentActor();

        $this->signedIn($this->user);

        $record = RecordReference::to(Plan::class, $this->written($this->agent)->id);

        $this->signedIn($this->user);

        return $record;
    }

    /**
     * A plan of the agent written with the yes, whose first task the agent started.
     */
    private function startedPlan(ApprovedAhead $yes): Plan
    {
        $plan = Plan::query()->findOrFail($this->written($this->agent, $yes)->id);

        $this->startTask($plan->taskIds()[0]);

        return $plan->refresh();
    }

    /**
     * @param  string  $taskId
     * @return void
     */
    private function startTask(string $taskId): void
    {
        $this->app['auth']->forgetGuards();

        $this->current()->actAs($this->agent);

        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));
    }

    /**
     * @param  Actor  $user
     * @return void
     */
    private function deleteUser(Actor $user): void
    {
        $this->actingOwner();

        $this->dispatch(new DeleteUserCommand($user->actorId()));
    }

    /**
     * @param  Actor  $user
     * @return void
     */
    private function signedIn(Actor $user): void
    {
        Assert::assertInstanceOf(User::class, $user);

        $this->actingAs($user);

        $this->current()->actAs($user);
    }

    /**
     * @param  RecordReference  $subject
     * @return ApprovedAhead
     */
    private function yesTo(RecordReference $subject): ApprovedAhead
    {
        return new ApprovedAhead($this->domain(PlansApi::class)->approveAhead($subject), $subject);
    }

    /**
     * A plan of the agent, written as a job of the journal writes it: with nobody signed in.
     */
    private function written(Actor $agent, ApprovedAhead|null $ahead = null): PlanContract
    {
        $this->app['auth']->forgetGuards();

        return $this->domain(PlansApi::class)->write(
            $agent->actorId(),
            title: 'Ship it',
            brief: 'Release 6.',
            projectId: 'none',
            phases: [
                new PlannedPhase('Build', 'It runs.', [
                    new PlannedTask('Wire it', 'Do it.'),
                    new PlannedTask('Ship it', 'Do it.'),
                ]),
            ],
            approval: PlanApproval::LeftToUser,
            ahead: Option::fromValue($ahead),
        );
    }

    /**
     * @param  string  $code
     * @param  callable  $work
     * @return void
     */
    private function assertRefused(string $code, callable $work): void
    {
        try {
            $work();
        } catch (Throwable $refusal) {
            Assert::assertSame(__("plans.refused.{$code}"), $refusal->getMessage());

            return;
        }

        Assert::fail("Nothing refused it with {$code}.");
    }
}
