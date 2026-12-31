<?php

declare(strict_types=1);

namespace Tests\Tasks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Models\Skill;
use Domain\Skills\SkillsDomain;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskHandedOut;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Triggers\TaskGiven;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(TaskGiven::class)]
#[RequiresOptionalDomain(TasksDomain::class)]
#[RequiresOptionalDomain(SkillsDomain::class)]
final class TaskTriggersTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_task_with_the_word_has_its_holder_read_the_skill_and_another_does_not(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $skillId = $this->guarding([[
            'key' => 'task.given',
            'words' => ['interview'],
        ]]);

        $this->hand($agent, 'Fix the door', 'Nothing about it.');

        $this->assertSame([], $this->unreadOf($agent));

        $this->hand($agent, 'Plan the interviews', 'With the team.');

        $this->assertSame([$skillId], $this->unreadOf($agent));
    }

    public function test_a_completed_task_has_its_holder_read_the_skill(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $skillId = $this->guarding([['key' => 'task.completed']]);
        $data = CreateTaskData::new(title: 'Fix the door', holder: $agent->actorId());
        $task = $this->dispatch(new CreateTaskCommand($data));

        $this->assertSame([], $this->unreadOf($agent));

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));

        $this->assertSame([$skillId], $this->unreadOf($agent));
    }

    /**
     * Gives the agent a task, as the journal does when it starts its next one.
     */
    private function hand(Actor $agent, string $title, string $brief): void
    {
        $data = CreateTaskData::new(title: $title, brief: $brief, holder: $agent->actorId());
        $task = $this->dispatch(new CreateTaskCommand($data));

        $this->journal->dispatched([new TaskHandedOut($task->id, $agent->actorId())], static function (AssertableJournal $journal): void {});
    }

    /**
     * The skills the agent has to read.
     *
     * @param  Actor  $agent
     * @return list<string>
     */
    private function unreadOf(Actor $agent): array
    {
        $frames = ActorFrame::query()->forActor($agent->actorId())->forTypes(['skills.read'])->get();

        return $frames->flatMap(static fn (ActorFrame $frame): array => $frame->data['unreadIds'])->values()->all();
    }

    /**
     * The id of a shipped skill that is read on the conditions of the rows.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return string
     */
    private function guarding(array $rows): string
    {
        $data = CreateSkillData::new(name: 'interviews', description: 'Read first.', body: '# Text');

        $this->dispatch(new WriteShippedSkillCommand(ShippedSkillData::new('interviews', $data, $rows)));

        return Skill::query()->shippedAs('interviews')->sole()->id;
    }
}
