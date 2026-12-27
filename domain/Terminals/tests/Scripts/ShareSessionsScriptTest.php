<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Domain\Terminals\Tests\Concerns\SweepsCopies;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The folders of chats that hold the first part of a session another folder goes on with.
 */
#[TestSubject('resources/terminal/lib/share-sessions.sh')]
final class ShareSessionsScriptTest extends EngineTestCase
{
    use SweepsCopies;

    private const string OLDEST = '01man2y684293d1728s25ysnqt';

    private const string OLDER = '01man2y684293d1728s25ysnqv';

    private const string NEWEST = '01man2y684293d1728s25ysnqw';

    /**
     * A session as the driver keeps it, under the folder it works in.
     */
    private const string SESSION = 'projects/-home-ada-site/first.jsonl';

    public function test_an_older_session_stands_for_the_one_that_goes_on_with_it(): void
    {
        $start = random_bytes(300 * 1024);
        $more = $start.random_bytes(1024);

        $oldest = $this->fileOf(self::OLDEST, self::SESSION, $start, 3);
        $older = $this->fileOf(self::OLDER, self::SESSION, $more, 2);
        $newest = $this->fileOf(self::NEWEST, self::SESSION, "{$more}\nlast", 1);

        $this->look([]);

        $this->assertSame(fileinode($newest), fileinode($oldest));
        $this->assertSame(fileinode($newest), fileinode($older));
        $this->assertSame("{$more}\nlast", File::get($oldest));
        $this->assertSame([], File::glob("{$this->chats}/*/projects/*/*.shared"));
    }

    public function test_a_session_that_went_another_way_keeps_its_own_file(): void
    {
        $start = random_bytes(300 * 1024);
        $other = $start.'one way';

        $file = $this->fileOf(self::OLDEST, self::SESSION, $other, 2);

        $this->fileOf(self::NEWEST, self::SESSION, $start.'and quite another', 1);
        $this->look([]);

        $this->assertSame($other, File::get($file));
    }

    public function test_a_session_before_the_last_one_of_its_folder_stays_older_than_that(): void
    {
        $start = random_bytes(300 * 1024);

        $first = $this->fileOf(self::OLDEST, self::SESSION, $start, 9);
        $last = $this->fileOf(self::OLDEST, 'projects/-home-ada-site/last.jsonl', 'the last one', 8);

        $this->fileOf(self::NEWEST, self::SESSION, $start.'more', 1);
        $this->look([]);

        $this->assertSame($start, File::get($first));
        $this->assertLessThan(filemtime($last), filemtime($first));
    }

    public function test_other_files_are_shared_only_when_they_are_the_same(): void
    {
        $output = random_bytes(300 * 1024);
        $same = 'projects/-home-ada-site/first/tool-results/same.txt';
        $changed = 'projects/-home-ada-site/first/tool-results/changed.txt';

        $files = [
            $this->fileOf(self::OLDEST, $same, $output, 2),
            $this->fileOf(self::OLDEST, $changed, $output, 2),
        ];

        $newer = $this->fileOf(self::NEWEST, $same, $output, 1);

        $this->fileOf(self::NEWEST, $changed, $output.'more', 1);
        $this->look([]);

        $this->assertSame(fileinode($newer), fileinode($files[0]));
        $this->assertSame($output, File::get($files[1]));
    }

    public function test_a_folder_something_runs_in_is_left_alone(): void
    {
        $start = random_bytes(300 * 1024);
        $file = $this->fileOf(self::OLDEST, self::SESSION, $start, 2);

        $this->fileOf(self::NEWEST, self::SESSION, $start.'more', 1);

        File::put("{$this->folder}/launcher.sh", "sleep 60\n");

        $launcher = Process::start(['sh', "{$this->folder}/launcher.sh"]);
        $chat = "{$this->chats}/".self::OLDEST;

        File::put("{$chat}/running.json", json_encode(['pid' => $launcher->id()], JSON_THROW_ON_ERROR));
        touch($chat, time() - 11 * 60);

        $this->look([]);
        $this->assertSame($start, File::get($file));

        $launcher->stop(0);
    }

    /**
     * Makes a file in the folder of a chat, last changed so many hours ago, and gives its path. Nothing runs in the chat.
     */
    private function fileOf(string $run, string $name, string $content, int $hoursAgo): string
    {
        $chat = "{$this->chats}/{$run}";
        $file = "{$chat}/{$name}";
        $changed = time() - $hoursAgo * 3600;

        File::ensureDirectoryExists(dirname($file));
        File::put($file, $content);
        touch($file, $changed);
        touch($chat, $changed);

        return $file;
    }
}
