<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Processes\Commands\StartProcess\StartProcessCommand;
use App\Processes\Enums\RunOrigin;
use App\Processes\Exceptions\StartProcessRefused;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An agent starts a watched command in its own container: the admitted run is bound to its session and container, its
 * supervisor is started once it is kept, and its output number comes back at once; a session without a container,
 * or a line that is not one plain command, starts nothing.
 */
#[TestsCommand(StartProcessCommand::class)]
final class StartProcessTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.processes.runner' => true]);
        $this->journal->owner()->agent('Builder')->holdSupervisorStarts();
    }

    public function test_the_run_is_bound_to_the_agents_container_and_its_supervisor_started(): void
    {
        $session = $this->journal->sessionOf('Builder');
        $session->runIn('container-1');

        $number = $this->journal->runAs('Builder', new StartProcessCommand('cat composer.json'));
        $run = $this->journal->assertSupervisorStarted($number)->runOfOutput($number);

        $this->assertSame(
            [RunOrigin::Watched, $session->id, 'container-1'],
            [$run->origin, $run->initiating_session_id, $run->container_id],
        );
    }

    public function test_a_session_without_a_container_starts_nothing(): void
    {
        $this->expectExceptionObject(StartProcessRefused::noContainer());

        $this->journal->runAs('Builder', new StartProcessCommand('cat composer.json'));
    }

    public function test_a_line_of_more_than_one_plain_command_starts_nothing(): void
    {
        $this->journal->sessionOf('Builder')->runIn('container-1');

        $this->expectExceptionObject(StartProcessRefused::notOneCommand());

        $this->journal->runAs('Builder', new StartProcessCommand('cat composer.json | wc -l'));
    }
}
