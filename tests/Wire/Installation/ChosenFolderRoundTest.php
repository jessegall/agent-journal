<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockDocker;
use Tests\Support\UsesTemporaryFolder;
use Tests\TestCase;

/**
 * The updater's folder search round answers a waiting request in the shared exports folder against a mock Docker, and
 * writes its files through names nobody can place beforehand, so a link left in the folder is never followed.
 */
#[OverTheWire]
final class ChosenFolderRoundTest extends TestCase
{
    use UsesTemporaryFolder;

    private const string REQUEST_ID = 'search-1';

    private const string UNTOUCHED = 'untouched';

    public function test_a_link_left_at_the_old_temporary_names_is_never_followed(): void
    {
        $this->makeTemporaryFolder('chosen-folder-round');
        $exports = "{$this->root}/install/project-exports";
        File::ensureDirectoryExists($exports);
        File::ensureDirectoryExists("{$this->root}/mock");
        File::put("{$this->root}/victim", self::UNTOUCHED);
        symlink("{$this->root}/victim", "{$exports}/folder-search.result.json.next");
        symlink("{$this->root}/victim", "{$exports}/folder-search.started.next");
        $request = ['id' => self::REQUEST_ID, 'requestedAt' => time(), 'within' => '', 'name' => 'shop'];
        File::put("{$exports}/folder-search.request.json", json_encode($request, JSON_THROW_ON_ERROR));

        $round = $this->runRound();

        $this->assertSame(0, $round->getExitCode(), $round->getErrorOutput());
        $this->assertSame(self::UNTOUCHED, File::get("{$this->root}/victim"));
        $this->assertSame(self::REQUEST_ID, File::json("{$exports}/folder-search.result.json")['id']);
        $this->assertSame(self::REQUEST_ID, File::get("{$exports}/folder-search.started"));
    }

    private function runRound(): Process
    {
        $docker = new MockDocker("{$this->root}/mock");
        $round = new Process(
            [PHP_BINARY, base_path('.docker/updater/php/find-chosen-folder.php')],
            "{$this->root}/install",
            [...$docker->environment(), 'JOURNAL_HOME' => $this->root, 'PROJECT_SEARCH_ROOTS' => $this->root],
        );
        $round->run();

        return $round;
    }
}
