<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use Domain\Plugins\Support\SwitchedOnPluginReader;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(SwitchedOnPluginReader::class)]
final class SwitchedOnPluginReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsImportedReleases;

    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_a_plugin_on_in_many_projects_is_read_once_as_the_last_of_them_has_it(): void
    {
        $owner = $this->journalOwner();
        $projectId = '';

        $this->useImportedReleases($owner->actorId());

        $release = $this->approvedImport($owner, '2.0.0', ['project.read']);

        foreach (range(1, 12) as $_) {
            $this->travel(1)->minutes();

            $projectId = Str::upper((string) Str::ulid());

            $this->switchedOn($owner, $release, $projectId);
        }

        $projectIds = [];

        $queries = $this->queriesOn('project_plugins', function () use (&$projectIds): void {
            $projectIds = $this->app->make(SwitchedOnPluginReader::class)->plugins()->pluck('project_id')->all();
        });

        $this->assertSame([$projectId], $projectIds);
        $this->assertCount(1, $queries);
        $this->assertStringContainsString('distinct on ("plugin_id")', $queries[0]);
    }
}
