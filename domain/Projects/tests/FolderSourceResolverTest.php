<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Support\FolderSourceResolver;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[Tests(FolderSourceResolver::class)]
final class FolderSourceResolverTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_volume_resolves_by_its_name_where_the_installation_has_no_host_folders(): void
    {
        $this->actor();

        $this->agentsDocker();

        $volume = $this->volumeStorage($this->projectIn(''));

        config(['projects.host_folders' => false]);

        $actual = $this->app->make(FolderSourceResolver::class)->sourceOf($volume->asResource());

        $this->assertSame(
            $volume->location,
            $actual,
        );
    }

    public function test_a_folder_is_refused_where_the_installation_has_no_host_folders(): void
    {
        $this->actor();

        $this->exportsFolder();

        $folder = $this->projectIn('/srv/work/atlas')->getFolderStorage();

        config(['projects.host_folders' => false]);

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
            $actual,
        );
    }
}
