<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Models\Runs\ProcessOutput;
use App\Models\Runs\ProcessRun;
use App\Processes\Commands\StartProcess\StartProcessCommand;
use App\Processes\Enums\RunOrigin;
use App\Processes\Exceptions\StartProcessRefused;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An agent starts a watched command in its own container: the admitted run is bound to its session and container and
 * its output number comes back at once; a session without a container starts nothing.
 */
#[TestsCommand(StartProcessCommand::class)]
final class StartProcessTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.processes.runner' => true]);
        $this->journal->owner()->agent('Builder');
    }

    public function test_the_run_is_bound_to_the_agents_container_and_its_number_comes_back(): void
    {
        $session = $this->journal->sessionOf('Builder');
        $session->runIn('container-1');

        $number = $this->journal->runAs('Builder', new StartProcessCommand('cat composer.json'));
        $output = ProcessOutput::findByNumber($number);
        $this->assertInstanceOf(ProcessOutput::class, $output);
        $run = ProcessRun::findForAnyActor($output->process_run_id);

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
}
