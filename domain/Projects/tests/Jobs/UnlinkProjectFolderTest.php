<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\UnlinkProjectStorage\UnlinkProjectStorageCommand;
use Domain\Projects\Jobs\ResumeStorageWork;
use Domain\Projects\Jobs\UnlinkProjectFolder;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;

#[Tests(UnlinkProjectFolder::class)]
final class UnlinkProjectFolderTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_given_folder_is_taken_away_and_the_folder_goes_once_the_server_did(): void
    {
        $exports = $this->exportsFolder();
        $project = $this->project();
        $storage = $project->getFolderStorage();

        file_put_contents("{$exports}/bound.list", "{$storage->id} /srv/work/atlas\n");

        $this->unlink($project);

        $this->assertStringContainsString(implode(' ', [
            'take',
            $storage->id,
        ]), (string) file_get_contents("{$exports}/asked.list"));

        $this->assertNotNull($storage->fresh());

        file_put_contents("{$exports}/bound.list", '');

        $this->app->make(Dispatcher::class)->dispatchSync(new ResumeStorageWork());

        $this->assertNull($storage->fresh());
        $this->assertDirectoryExists($exports);
    }

    public function test_a_folder_the_server_never_gave_goes_at_once(): void
    {
        $this->exportsFolder();

        $project = $this->project();
        $storage = $project->getFolderStorage();

        $this->unlink($project);

        $this->assertNull($storage->fresh());
    }

    /**
     * A project with a folder on the server.
     */
    private function project(): Project
    {
        $this->actor();

        return $this->projectIn('/srv/work/atlas');
    }

    /**
     * Unlinks the project's folder; its work runs at once.
     */
    private function unlink(Project $project): void
    {
        $storage = $project->getFolderStorage();

        $this->dispatch(new UnlinkProjectStorageCommand($project->id, $storage->id));
    }
}
