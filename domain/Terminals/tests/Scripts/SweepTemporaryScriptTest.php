<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Domain\Terminals\Tests\Concerns\SweepsCopies;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The round of a user's machine through the temporary folders of its chats.
 */
#[TestSubject('resources/terminal/lib/sweep-temporary.sh')]
final class SweepTemporaryScriptTest extends EngineTestCase
{
    use SweepsCopies;

    private const int SECONDS_OF_A_DAY = 86400;

    public function test_a_folder_goes_a_day_after_its_last_use_and_the_journal_hears_how_much_is_left(): void
    {
        $old = $this->temporaryFolderOf('old', self::SECONDS_OF_A_DAY + 60);
        $recent = $this->temporaryFolderOf('recent', self::SECONDS_OF_A_DAY - 60);
        $used = $this->temporaryFolderOf('used', self::SECONDS_OF_A_DAY * 9);

        File::put("{$this->folder}/launcher.sh", "sleep 60\n");

        $launcher = Process::start(['sh', "{$this->folder}/launcher.sh"]);

        File::put("{$used}.run", "{$launcher->id()}\n");
        File::put("{$old}.run", "999999\n");
        File::put(dirname($old).'/gone.run', "999999\n");

        $this->look([]);

        $this->assertDirectoryDoesNotExist($old);
        $this->assertFileDoesNotExist("{$old}.run");
        $this->assertFileDoesNotExist(dirname($old).'/gone.run');
        $this->assertDirectoryExists($recent);
        $this->assertDirectoryExists($used);

        clearstatcache();
        $this->assertGreaterThan(time() - 60, filemtime($used));
        $this->assertCount(1, preg_grep('/^chatProject=.+&chatKilobytes=\d+&temporaryKilobytes=[1-9]\d*&diskTotalKilobytes=[1-9]\d*&diskFreeKilobytes=\d+/', $this->requests()));

        $launcher->stop(0);
    }

    #[TestWith(['', true])]
    #[TestWith(['yes', false])]
    public function test_the_folders_are_measured_again_until_the_journal_heard_how_much_they_hold(
        string $away,
        bool $isMeasured,
    ): void {
        $this->environment['AWAY'] = $away;

        $this->look([]);

        $this->assertCount(1, preg_grep('/^chatProject=/', $this->requests()));
        $this->assertSame($isMeasured, File::exists("{$this->chats}/.temporary-measured"));
    }

    public function test_the_folder_of_a_chat_that_is_done_goes_with_it(): void
    {
        $chat = "{$this->chats}/01man2y684293d1728s25ysnqt";
        $temporary = $this->temporaryFolderOf('25ysnqt', 60);

        File::ensureDirectoryExists($chat);
        File::put("{$chat}/temporary", "25ysnqt\n");

        $this->look(['doneChats' => [basename($chat)]]);

        $this->assertDirectoryDoesNotExist($chat);
        $this->assertDirectoryDoesNotExist($temporary);
    }

    /**
     * Makes the temporary folder of a chat that was last used so many seconds ago, with a file in it.
     */
    private function temporaryFolderOf(string $name, int $secondsAgo): string
    {
        $folder = "{$this->folder}/.local/share/journal/tmp/{$name}";

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/left.txt", str_repeat('left', 2048));

        touch($folder, time() - $secondsAgo);

        return $folder;
    }
}
