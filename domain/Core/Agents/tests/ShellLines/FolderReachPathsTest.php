<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\ShellLines;

use App\Engine\Options\Some;
use App\Engine\Projects\PrivatePathRule;
use App\Engine\Shell\Lines\Enums\LineOutcome;
use App\Engine\Shell\Lines\ShellLineReader;
use Domain\Core\Agents\Support\FolderReach;
use Domain\Core\Agents\Support\PathWordReader;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The paths outside its folder PHP finds in a line, which the program in Rust has to find as well
 * (rust/hooks/tests/reach.rs).
 */
#[TestSubject(PathWordReader::class)]
final class FolderReachPathsTest extends EngineTestCase
{
    private const string COMMANDS = 'tests/Engine/Fixtures/ShellCorpus/cases.jsonl';

    private const string FILE = 'tests/Fixtures/ToolCards/paths.json';

    /**
     * Set to write the file anew, after a change of what a line reaches.
     */
    private const string WRITES = 'WRITE_TOOL_CARD_CASES';

    private const string FOLDER = '/Users/ada/copies/builder/project';

    /**
     * A folder outside that was named to the agent, which it may read.
     */
    private const string NAMED = '/Users/ada/shared';

    /**
     * In how many batches the kept commands are read, as all in one go takes too long for one test.
     */
    private const int BATCH_COUNT = 4;

    /**
     * Lines that name a place outside in every way a line can, and some that only look like it.
     */
    private const array LINES = [
        'rg -ni "approval" /Users/ada',
        'rg --files ~',
        'find / -name "*.php"',
        'cat ../../other/secret.txt',
        'cat ../../other/a.txt ../../other/b.txt ../../other/a.txt',
        'cd /Users/ada/projects/other && ls',
        'cd /Users/ada/shared && cat notes/a.txt ../other/b.txt',
        'cd /Users/ada/shared; ls; cd -; ls',
        '(cd /Users/ada/shared && ls docs) && ls docs',
        '(cd ../.. && cat a.txt); cat ../a.txt',
        'cd app && cat ../../notes.txt',
        'cd app && cat ../notes.txt',
        'cd "$PLACE" && cat ../notes.txt',
        'cd; ls',
        'rg --cwd=/Users/ada/projects foo',
        'rg --cwd=/ foo',
        'echo hi > /Users/ada/notes.txt',
        'echo hi >/Users/ada/notes.txt 2>/dev/null',
        'sort < ~/a.txt > b.txt',
        'grep -rn foo /',
        'grep -rn /Users/ada/a.txt app',
        'grep -n 5 /Users/ada/a.txt',
        'grep "$text" /Users/ada',
        'grep -f /Users/ada/texts.txt app',
        'time find / -name "*.php"',
        'find . -name a | xargs grep /Users/ada app',
        'find . -name a | xargs -n 1 grep foo /Users/ada',
        'git -C /Users/ada/projects/other status',
        'git log -- /',
        'git grep /Users/ada -- app',
        'sudo rm -rf /',
        'cc -I/Users/ada/include a.c',
        'V=/Users/ada/other; cat $V/a.txt',
        'V=/Users/ada/other cat $V/a.txt',
        'export V=~/other && cat ${V}/a.txt "$V/b.txt"',
        'V=$(pwd); cat $V/../../a.txt',
        'FILES="/Users/ada/a.txt app/b.txt"; cat $FILES',
        'V=~/a; V=$(date); cat $V/b',
        'cat $HOME/a.txt',
        'cat "$PWD/../../a.txt"',
        'cat `printf a`',
        "cat '/Users/ada/a.txt'",
        'curl -d @/Users/ada/a.txt localhost',
        'cat /Users/ada/copies/builder/project-two/a.txt',
        'cat /Users/ada/copies/builder/project/../../a.txt',
        'cat /Users/ada/copies/builder/project/app/a.txt',
        'cat /Users/ada/.npm/log.txt /Users/ada/.tool/state.json /tmp/a.txt /private/var/folders/x/y',
        'cat /etc/hosts /hooks/journal /opt/homebrew/bin/x /opt/other',
        'cat /Users/ada/shared/a.md',
        'cat /Users/ada/shared/.env',
        'cat /Users/ada/shared/.env.example',
        'cat /Users/ada/shared/keys/server.pem',
        'cat /Users/ada/shared/*.md',
        'cat /Users/ada/shared/*',
        'echo a > /Users/ada/shared/a.md',
        'rm /Users/ada/shared/a.md',
        'for f in a b; do cat ~/$f /Users/ada/c.txt; done',
        'for f in a b; do cat "$f" /etc/hosts "/Users/ada/shared/a.md"; done',
        'while read l; do echo x:/Users/ada/d.txt; done < ~/e.txt',
        'ls //Users//ada',
        'ls /Users/ada/./copies/builder/project',
        'ls ..',
        'ls app/../..',
        'ls app/../../..',
        'docker run --rm --volume /Users/ada/copies/builder/project/Caddyfile:/etc/caddy/Caddyfile:ro caddy',
        'docker run -v /Users/ada/other:/etc/caddy/Caddyfile:ro caddy',
        'docker run --volume=/Users/ada/other:/var/lib/data caddy',
        'docker run --mount type=bind,source=/Users/ada/copies/builder/project,target=/etc/app caddy',
        'docker run --mount type=bind,src=/Users/ada/other,target=/etc/app caddy',
        'docker run --workdir /var/www --mount=type=bind,source=/Users/ada/copies/builder/project,target=/opt/app '
            .'caddy',
        'docker compose run -v ./data:/var/lib/data -w /usr/src web',
        'docker compose run -v /Users/ada/other:/var/lib/data web',
        'docker exec --workdir /etc/caddy web ls',
        'docker cp web:/etc/caddy/Caddyfile /Users/ada/copies/builder/project/Caddyfile',
        'docker compose cp web:/var/log/app.log /Users/ada/other/app.log',
        'sudo docker run -v /Users/ada/copies/builder/project:/opt/app caddy',
        'docker run -v /:/var/host caddy',
    ];

    public function test_the_kept_paths_are_those_of_the_written_lines(): void
    {
        $paths = array_map($this->pathsOf(...), array_combine(self::LINES, self::LINES));

        $this->assertKept('written', $paths);
    }

    #[TestWith([0])]
    #[TestWith([1])]
    #[TestWith([2])]
    #[TestWith([3])]
    public function test_the_kept_paths_are_those_of_the_kept_commands(int $batch): void
    {
        $cases = array_map(
            static fn (string $case): array => json_decode($case, true, flags: JSON_THROW_ON_ERROR),
            file(base_path(self::COMMANDS), FILE_IGNORE_NEW_LINES),
        );

        $sources = array_column($cases, 'source', 'id');
        $size = (int) ceil(count($sources) / self::BATCH_COUNT);

        $this->assertKept('kept', array_map($this->pathsOf(...), array_slice($sources, $batch * $size, $size, true)));
    }

    /**
     * The paths outside the folder in the line, as the line wrote them.
     *
     * @param  string  $source
     * @return list<string>
     */
    private function pathsOf(string $source): array
    {
        $line = $this->app->make(ShellLineReader::class)->read($source);
        $reach = FolderReach::from(self::FOLDER, ['.tool'], new Some(self::FOLDER));
        $private = $this->app->make(PrivatePathRule::class);
        $onlyReads = $line->outcome->isNot(LineOutcome::Complete) || $line->isReadOnly;

        return $reach->outsideOf($line, static fn (string $path): bool => $onlyReads
            && ! $private->matches($path)
            && FolderReach::contains(self::NAMED, $path), static fn (): bool => false);
    }

    /**
     * Holds the paths against those that were kept, or keeps them when the file is written anew.
     *
     * @param  string  $part
     * @param  array<string, list<string>>  $paths
     */
    private function assertKept(string $part, array $paths): void
    {
        $file = base_path(self::FILE);
        $kept = File::exists($file) ? File::json($file, JSON_THROW_ON_ERROR) : [];

        if (getenv(self::WRITES) !== false) {
            $kept[$part] = [...($kept[$part] ?? []), ...$paths];

            File::put($file, json_encode($kept, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
        }

        $this->assertSame(
            $paths,
            array_intersect_key($kept[$part], $paths),
            'Run this test with '.self::WRITES.'=1 and test Rust again.',
        );
    }
}
