<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommandDispatcher;
use App\Projects\Commands\ProvisionLocalProject\ProvisionLocalProjectCommand;
use App\Projects\Models\Project;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The journal provisions the installation's own project by its key and label; provisioning again makes nothing twice.
 */
#[TestsCommand(ProvisionLocalProjectCommand::class)]
final class ProvisionLocalProjectTest extends TestCase
{
    use RefreshHookDatabase;

    private const string KEY = 'journal';

    private const string LABEL = 'Journal';

    public function test_it_makes_the_project_of_the_key_and_label(): void
    {
        $this->provision();

        $this->assertSame(self::LABEL, Project::query()->withKey(self::KEY)->sole()->label);
    }

    public function test_provisioning_again_makes_nothing_twice(): void
    {
        $this->provision();
        $this->provision();

        $this->assertSame(1, Project::query()->withKey(self::KEY)->count());
    }

    private function provision(): void
    {
        $this->app->make(JournalCommandDispatcher::class)->runAsJournal(
            CommandEntry::HostControl,
            'projects local-provision',
            new ProvisionLocalProjectCommand(self::KEY, self::LABEL),
        );
    }
}
