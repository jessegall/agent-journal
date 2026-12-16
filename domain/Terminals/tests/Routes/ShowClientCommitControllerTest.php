<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\Http\Controllers\ShowClientCommitController;
use Domain\Terminals\Tests\Concerns\LinksFolders;

#[Tests(ShowClientCommitController::class)]
final class ShowClientCommitControllerTest extends EngineTestCase
{
    use LinksFolders;

    /**
     * The commit.
     */
    private const string COMMIT = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    public function test_a_linked_folder_reads_the_commit_the_journal_runs(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->writeStatus();

        $this->withToken($key)->getJson(route('terminals.client'))
            ->assertOk()
            ->assertJsonPath('commit', self::COMMIT);
    }

    public function test_a_key_no_folder_holds_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->withToken('not-a-key')->getJson(route('terminals.client'))->assertUnauthorized();
    }

    /**
     * Writes the status file of an updates folder the journal reads.
     */
    private function writeStatus(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        mkdir($folder);

        file_put_contents("{$folder}/status", 'installed='.self::COMMIT."\n");
    }
}
