<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Instructions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Projects\Instructions\ProjectFolderPlaceholder;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectFolderPlaceholder::class)]
final class ProjectFolderPlaceholderTest extends EngineTestCase
{
    /**
     * The folder the user started the terminal chat in.
     */
    private const string MACHINE_FOLDER = '/Users/ada/projects/shop';

    public function test_an_agent_on_the_users_machine_is_given_its_folder_there(): void
    {
        $actor = $this->actor();

        $this->dispatch(
            new CreateDriverRunCommand(
                $actor->actorId(),
                'chat',
                DriverRun::hashOf('terminal-token'),
                TerminalDriver::class,
                workingFolder: Some::create(self::MACHINE_FOLDER),
            ),
        );

        $actual = $this->app->make(ProjectFolderPlaceholder::class)->valueFor($actor)->get();

        $this->assertSame(
            self::MACHINE_FOLDER,
            $actual,
        );
    }

    public function test_an_agent_in_its_container_without_a_project_is_given_no_folder(): void
    {
        $actor = $this->actor();

        $this->dispatch(
            new CreateDriverRunCommand(
                $actor->actorId(),
                'chat',
                DriverRun::hashOf('run-token'),
                StreamJsonDriver::class,
                workingFolder: Some::create(self::MACHINE_FOLDER),
            ),
        );

        $this->assertTrue($this->app->make(ProjectFolderPlaceholder::class)->valueFor($actor)->isEmpty());
    }
}
