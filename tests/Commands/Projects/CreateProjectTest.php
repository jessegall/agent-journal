<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Bus\JournalCommandDispatcher;
use App\Projects\Commands\CreateProject\CreateProjectCommand;
use App\Projects\Models\Project;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A project's folder is named after its label; a second project of the same label gets the end of its id added, so
 * no two projects share a folder name.
 */
#[TestsCommand(CreateProjectCommand::class)]
final class CreateProjectTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_folder_is_named_after_the_label(): void
    {
        $this->create('orchard-one', 'Orchard');

        $this->assertSame('orchard', Project::query()->withKey('orchard-one')->sole()->folder_name);
    }

    public function test_a_taken_folder_name_gets_the_end_of_the_id(): void
    {
        $this->create('orchard-one', 'Orchard');
        $this->create('orchard-two', 'Orchard');

        $second = Project::query()->withKey('orchard-two')->sole();
        $suffix = strtolower(substr($second->id, -6));

        $this->assertSame("orchard-{$suffix}", $second->folder_name);
    }

    private function create(string $key, string $label): void
    {
        $this->app->make(JournalCommandDispatcher::class)->run(new CreateProjectCommand($key, $label));
    }
}
