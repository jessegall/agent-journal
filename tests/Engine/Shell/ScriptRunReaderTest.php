<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Scripts\Dto\ScriptReading;
use App\Engine\Shell\Scripts\Dto\ScriptRun;
use App\Engine\Shell\Scripts\ScriptRunReader;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(ScriptRunReader::class)]
final class ScriptRunReaderTest extends EngineTestCase
{
    /**
     * The folder the lines run in.
     */
    private const string FOLDER = '/work/shop';

    #[TestWith(['python3 tools/count.py --all', '/work/shop/tools/count.py'])]
    #[TestWith(['python3.12 -X dev ./count.py', '/work/shop/count.py'])]
    #[TestWith(['php -d memory_limit=1G /tmp/count.php', '/tmp/count.php'])]
    #[TestWith(['cd tools && node ../count.js', '/work/shop/count.js'])]
    #[TestWith(['./count.sh one two', '/work/shop/count.sh'])]
    #[TestWith(['sudo -u ada bash count.sh', '/work/shop/count.sh'])]
    #[TestWith(['timeout 30 sh count.sh', '/work/shop/count.sh'])]
    #[TestWith(['PAGE=2 ruby count.rb', '/work/shop/count.rb'])]
    #[TestWith(['php < count.php', '/work/shop/count.php'])]
    #[TestWith(['sh -c "cd tools && python3 count.py"', '/work/shop/tools/count.py'])]
    public function test_a_file_given_to_an_interpreter_or_run_by_its_path_is_a_script(string $line, string $path): void
    {
        $paths = array_map(
            static fn (ScriptRun $run): string => $run->path->getOrElse(''),
            $this->readingOf($line)->runs,
        );

        $this->assertContains($path, $paths);
    }

    #[TestWith(["python3 - <<'E'\nimport os\n\nprint(os.name)\nE"])]
    #[TestWith(["python3 <<'E'\nimport os\n\nprint(os.name)\nE"])]
    #[TestWith(["cat <<'E' | python3\nimport os\n\nprint(os.name)\nE"])]
    #[TestWith(["python3 -c '\nimport os\n\nprint(os.name)\n'"])]
    #[TestWith(["docker exec -i shop php <<'E'\n<?php\n\necho 1;\nE"])]
    #[TestWith(["docker exec shop bash -lc 'ls\n\npwd'"])]
    public function test_an_inline_program_counts_its_nonblank_lines(string $line, int $count = 2): void
    {
        $runs = $this->readingOf($line)->runs;

        $this->assertCount(1, $runs);
        $this->assertTrue($runs[0]->path->isEmpty());
        $this->assertSame($count, $runs[0]->lineCount);
    }

    #[TestWith(['ls -la'])]
    #[TestWith(['git status && git diff'])]
    #[TestWith(['python3 -m http.server'])]
    #[TestWith(['npm run build'])]
    #[TestWith(['grep -rn "python3 count.py" docs'])]
    #[TestWith(["cat > notes.md <<'E'\npython3 count.py\nE"])]
    #[TestWith(["git commit -F - <<'E'\nA message\nE"])]
    public function test_a_line_that_runs_no_script_has_none(string $line): void
    {
        $this->assertSame([], $this->readingOf($line)->runs);
    }

    public function test_a_file_in_a_container_is_known_by_its_name(): void
    {
        [$run] = $this->readingOf('docker compose exec app php /app/count.php')->runs;

        $this->assertTrue($run->isInContainer);
        $this->assertTrue($run->isOfFile('/work/shop/count.php'));
        $this->assertFalse($run->isOfFile('/work/shop/other.php'));
    }

    public function test_a_file_outside_a_container_is_known_by_its_whole_path_or_from_the_root_of_the_project(): void
    {
        [$run] = $this->readingOf('php tools/count.php')->runs;

        $this->assertTrue($run->isOfFile('/work/shop/tools/count.php'));
        $this->assertTrue($run->isOfFile('tools/count.php'));
        $this->assertFalse($run->isOfFile('/elsewhere/tools/count.php'));
    }

    public function test_the_files_a_line_writes_text_into_are_read_and_those_of_other_output_are_not(): void
    {
        $line = "cat > count.py <<'E'\nprint(1)\nE\necho 'print(2)' >> /tmp/more.py; npm run build > build.log";

        $this->assertSame(['/work/shop/count.py', '/tmp/more.py'], $this->readingOf($line)->writtenPaths);
    }

    public function test_a_run_only_matches_writes_earlier_on_its_line(): void
    {
        $reading = $this->readingOf('sh script.sh; echo code > script.sh; sh script.sh');

        $this->assertFalse($reading->runs[0]->hasPrecedingWrite);
        $this->assertTrue($reading->runs[1]->hasPrecedingWrite);
    }

    /**
     * What the reader finds in the line.
     */
    private function readingOf(string $line): ScriptReading
    {
        $read = $this->app->make(ShellLineReader::class)->read($line, ShellDialect::Bash);

        return $this->app->make(ScriptRunReader::class)->read($read, new Some(self::FOLDER));
    }
}
