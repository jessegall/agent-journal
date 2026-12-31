<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Support\FolderSourceResolver;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FolderSourceResolver::class)]
final class FolderSourceResolverTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_volume_resolves_by_its_name_where_the_installation_has_no_host_folders(): void
    {
        $this->actor();

        $this->agentsDocker();

        $volume = $this->volumeStorage($this->projectWithRemote());

        config(['projects.host_folders' => false]);

        $actual = $this->app->make(FolderSourceResolver::class)->sourceOf($volume->asResource());

        $this->assertSame(
            $volume->location,
            $actual->name,
        );
    }

    public function test_a_folder_is_refused_where_the_installation_has_no_host_folders(): void
    {
        $this->actor();

        $this->exportsFolder();

        $folder = $this->projectIn('/srv/work/atlas')->getFolderStorage();

        config(['projects.host_folders' => false]);
        $this->forgetSharedServices();

        $this->expectExceptionObject(ProjectRefused::hostFoldersUnavailable());

        $this->app->make(FolderSourceResolver::class)->sourceOf($folder->asResource());
    }

    public function test_a_folder_in_the_shared_projects_folder_resolves_by_its_path_with_host_folders(): void
    {
        $this->actor();

        config(['projects.host_folder' => '/projects']);

        Bus::fake([InspectFolder::class]);

        $folder = $this->projectIn('/projects/atlas')->getFolderStorage();
        $actual = $this->app->make(FolderSourceResolver::class)->sourceOf($folder->asResource());

        $this->assertSame(
            '/projects/atlas',
            $actual->name,
        );

        $this->assertTrue($actual->innerFolder->isEmpty());
    }

    public function test_a_folder_inside_other_project_folders_is_looked_up_from_the_outermost_one(): void
    {
        $this->actor();

        config(['projects.host_folder' => '/projects']);

        Bus::fake([InspectFolder::class]);

        $this->projectIn('/projects/atlas');
        $this->projectIn('/projects/atlas/packages');
        $this->projectIn('/projects/atlas-two');

        $inner = $this->projectIn('/projects/atlas/packages/site')->getFolderStorage();
        $actual = $this->app->make(FolderSourceResolver::class)->sourceOf($inner->asResource());

        $this->assertEquals(MountSource::of('/projects/atlas')->folder('packages/site'), $actual);

        $expected = Mount::innerFolder('/projects/atlas', 'packages/site/.git', '/code', true);
        $readOnlyAt = $actual->folder('.git')->readOnlyAt('/code');

        $this->assertEquals(
            $expected,
            $readOnlyAt,
        );
    }
}
