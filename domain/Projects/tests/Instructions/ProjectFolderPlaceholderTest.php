<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Instructions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Instructions\ProjectFolderPlaceholder;

#[Tests(ProjectFolderPlaceholder::class)]
final class ProjectFolderPlaceholderTest extends EngineTestCase
{
    /**
     * The folder the user started the terminal chat in.
     */
    private const string MACHINE_FOLDER = '/Users/ada/projects/shop';

    public function test_an_agent_on_the_users_machine_is_given_its_folder_there(): void
    {
        $actor = $this->actor();
        $tokenHash = DriverRun::hashOf('terminal-token');
        $workingFolder = Some::create(self::MACHINE_FOLDER);

        $this->dispatch(new CreateDriverRunCommand($actor->actorId(), 'chat', $tokenHash, TerminalDriver::class, workingFolder: $workingFolder));

        $this->assertSame(self::MACHINE_FOLDER, $this->app->make(ProjectFolderPlaceholder::class)->valueFor($actor)->get());
    }

    public function test_an_agent_in_its_container_without_a_project_is_given_no_folder(): void
    {
        $actor = $this->actor();
        $tokenHash = DriverRun::hashOf('run-token');
        $workingFolder = Some::create(self::MACHINE_FOLDER);

        $this->dispatch(new CreateDriverRunCommand($actor->actorId(), 'chat', $tokenHash, StreamJsonDriver::class, workingFolder: $workingFolder));

        $this->assertTrue($this->app->make(ProjectFolderPlaceholder::class)->valueFor($actor)->isEmpty());
    }
}
