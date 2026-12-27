<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Models;

use App\Engine\Options\None;
use App\Models\User;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectPlugin::class)]
final class ProjectPluginTest extends EngineTestCase
{
    use SeedsImportedReleases;

    private const string MIGRATION = 'domain/Plugins/database/migrations/'
        .'2027_02_06_100000_keep_the_folders_a_plugin_checks_in_a_project.php';

    public function test_paths_a_project_had_before_the_upgrade_stay_and_count_as_set(): void
    {
        $manager = $this->newActor();
        $owner = $this->journalOwner();

        $this->useImportedReleases($manager->actorId());

        $narrowed = $this->narrowedChoice($owner, '1.0.0', ['app', 'web/js']);
        $whole = $this->narrowedChoice($owner, '2.0.0', []);

        $migration = require base_path(self::MIGRATION);

        $migration->down();

        $migration->up();

        $kept = $this->storedChoice($narrowed);

        $this->assertSame([['app', 'web/js'], []], [$kept->eligible_paths, $kept->left_out_paths]);
        $this->assertTrue($kept->folders_set_at->isDefined());
        $this->assertTrue($this->storedChoice($whole)->folders_set_at->isEmpty());
    }

    /**
     * A project of its own with the release on, narrowed to the paths.
     *
     * @param  User  $owner
     * @param  string  $version
     * @param  list<string>  $paths
     * @return ProjectPluginResource
     */
    private function narrowedChoice(User $owner, string $version, array $paths): ProjectPluginResource
    {
        $release = $this->approvedImport($owner, $version, ['project.read']);
        $choice = $this->switchedOnIn($owner, $release, strtoupper((string) Str::ulid()), new None());

        return $this->choiceWithSettings($owner, $choice, $paths, CheckRuns::Manual);
    }

    /**
     * The choice as it is stored now.
     */
    private function storedChoice(ProjectPluginResource $choice): ProjectPlugin
    {
        return Plugin::query()->findOrFail($choice->pluginId)->projectPlugins()->findOrFail($choice->id);
    }
}
