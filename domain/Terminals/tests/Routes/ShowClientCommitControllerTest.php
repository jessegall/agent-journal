<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Http\Controllers\ShowClientCommitController;
use Domain\Terminals\Support\TerminalUpdateOffer;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowClientCommitController::class)]
final class ShowClientCommitControllerTest extends EngineTestCase
{
    use LinksFolders;

    private const string COMMIT = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    public function test_a_linked_folder_reads_the_commit_the_journal_runs(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->writeStatus();

        $this->withToken($key)->getJson(route('terminals.client'))
            ->assertOk()
            ->assertJsonPath('commit', self::COMMIT)
            ->assertJsonPath('digest', $this->app->make(TerminalBundle::class)->digest());
    }

    public function test_the_digest_is_left_out_while_terminals_may_not_update_by_themselves(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->writeStatus();
        $this->dispatch(new UpdateSettingCommand(TerminalUpdateOffer::SETTING, false));

        $this->withToken($key)->getJson(route('terminals.client'))->assertOk()->assertJsonPath('digest', null);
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

        mkdir("{$folder}/reports", 0777, true);

        file_put_contents("{$folder}/reports/status", 'installed='.self::COMMIT."\n");
    }
}
