<?php

declare(strict_types=1);

namespace Tests\Engine\Files;

use App\Engine\Files\Jobs\TemporaryFolderCleaner;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesTemporaryFolders;

#[TestSubject(TemporaryFolderCleaner::class)]
final class TemporaryFolderCleanerTest extends EngineTestCase
{
    use LeavesTemporaryFolders;

    public function test_what_a_build_sent_to_docker_goes_after_an_hour_and_not_before(): void
    {
        $this->assertLeftFoldersGo(storage_path('framework/docker-contexts'), 3_600);
    }

    public function test_a_folder_of_another_in_the_same_place_stays(): void
    {
        $shared = storage_path('framework/testing/shared');

        config(['journal.accounts.driver_stdio_root' => $shared]);

        $agent = $this->leftFolder("{$shared}/01agent", 86_400);
        $left = $this->leftFolder("{$shared}/journal-disposable-", 86_400);

        $this->app->call([new TemporaryFolderCleaner(), 'handle']);

        $this->assertDirectoryExists($agent);
        $this->assertDirectoryDoesNotExist($left);
    }
}
