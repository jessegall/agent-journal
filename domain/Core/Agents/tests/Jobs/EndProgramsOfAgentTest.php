<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Jobs\EndProgramsOfAgent;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndProgramsOfAgent::class)]
final class EndProgramsOfAgentTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_the_runs_it_names_end_and_no_other(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $this->openRun($child, $inboxId);

        $this->app->call(new EndProgramsOfAgent([])->handle(...));

        $run = DriverRun::query()->openOfActor($child->actorId())->firstOrFail();

        $this->app->call(new EndProgramsOfAgent([$run->id])->handle(...));

        $this->assertTrue(DriverRun::query()->openOfActor($child->actorId())->doesntExist());
    }
}
