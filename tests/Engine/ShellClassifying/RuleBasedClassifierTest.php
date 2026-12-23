<?php

declare(strict_types=1);

namespace Tests\Engine\ShellClassifying;

use App\Engine\Shell\Classifying\Dto\LineClassification;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Classifying\RuleBasedClassifier;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\Enums\ShellLimit;
use App\Engine\Shell\Parsing\ShellLineReader;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(RuleBasedClassifier::class)]
final class RuleBasedClassifierTest extends EngineTestCase
{
    /**
     * The cases.
     */
    private const string CASES = __DIR__.'/../Fixtures/ShellCorpus/cases.jsonl';

    /**
     * The shown differences.
     */
    private const int SHOWN_DIFFERENCES = 25;

    /**
     * The names the corpus uses that the journal renamed.
     */
    private const array RENAMED = [
        'privilege_change' => 'elevate',
        'dynamic_word' => 'dynamic_argument',
    ];

    public function test_every_complete_case_classifies_as_its_frozen_expectation(): void
    {
        $reader = $this->app->make(ShellLineReader::class);
        $classifier = $this->app->make(RuleBasedClassifier::class);
        $differences = [];

        foreach ($this->completeCases() as $case) {
            $line = $reader->read($case['source'], ShellDialect::from($case['dialect']));
            $wanted = $this->expectationOf($case['expected']['classification']);
            $read = $this->summaryOf($classifier->classify($line));

            if ($read !== $wanted) {
                $differences[] = json_encode($case['source']).' expected '.json_encode($wanted).' read '.json_encode($read);
            }
        }

        $shown = array_slice($differences, 0, self::SHOWN_DIFFERENCES);

        $this->assertSame([], $shown, count($differences).' cases classify differently.');
    }

    /**
     * Lines each program family classifies, with the actions they need; no actions means the line is not known.
     *
     * @return Generator<string, array{string, list<Action>}>
     */
    public static function familyActions(): Generator
    {
        yield 'mktemp -d writes' => ['mktemp -d -t build.XXXX', [Action::Write]];

        yield 'git checkout of a path writes' => [
            'git checkout -- src/a.php',
            [Action::Read, Action::Write, Action::Edit, Action::Delete, Action::VersionControl],
        ];

        yield 'rg reads' => ['rg -n pattern src', [Action::Read]];

        yield 'ls -la reads' => ['ls -la', [Action::Read]];

        yield 'cut with a range at its option reads' => ['cut -c1-140', [Action::Read]];

        yield 'cut with a sign at its option reads' => ['cut -d: -f2-', [Action::Read]];

        yield 'ls -laT reads' => ['ls -laT src', [Action::Read]];

        yield 'a value cannot stand at an option that takes none' => ['cut -s1', []];

        yield 'head -20 reads' => ['head -20 notes.txt', [Action::Read]];

        yield 'sed -i edits' => ["sed -i 's/a/b/' file.txt", [Action::Read, Action::Edit]];

        yield 'sed prints' => ["sed -n '1,5p' file.txt", [Action::Read]];

        yield 'id reads the user' => ['id -u', [Action::Read]];

        yield 'test reads a file state' => ['test -r /home/journal/.account/planted', [Action::Read]];

        yield 'rm -f deletes' => ['rm -f old.log', [Action::Delete]];

        yield 'mv moves' => ['mv a b', [Action::Read, Action::Write, Action::Delete]];

        yield 'curl saving' => ['curl -o f https://example.com', [Action::Write, Action::Network]];

        yield 'curl fetching' => ['curl -fsSL https://example.com', [Action::Network]];

        yield 'kill' => ['kill -9 123', [Action::ProcessControl]];

        yield 'npm install' => [
            'npm install',
            [Action::Read, Action::Write, Action::Delete, Action::Network, Action::PackageInstall],
        ];

        yield 'pint fixes' => ['vendor/bin/pint', [Action::Read, Action::Edit, Action::Verification]];

        yield 'vite build' => ['vite build', [Action::Read, Action::Write, Action::Build]];

        yield 'npx takes the actions of its command' => ['npx vite build', [Action::Read, Action::Write, Action::Build]];

        yield 'npx of a program without rules' => ['npx frobnicate', []];

        yield 'git status --short' => ['git status --short', [Action::Read, Action::VersionControl]];

        yield 'git -C dir log' => ['git -C sub --no-pager log --oneline -5', [Action::Read, Action::VersionControl]];

        yield 'git branch --list' => ['git branch --list', [Action::Read, Action::VersionControl]];

        yield 'git branch topic' => ['git branch topic', [Action::Read, Action::Write, Action::VersionControl]];

        yield 'git branch -D topic' => ['git branch -D topic', [Action::Read, Action::Delete, Action::VersionControl]];

        yield 'git diff --ext-diff' => ['git diff --ext-diff', []];

        yield 'git -c is unresolved' => ['git -c core.pager=less log', []];

        yield 'git passes a setting that runs nothing' => [
            'git -c core.hooksPath=/dev/null status',
            [Action::Read, Action::VersionControl],
        ];

        yield 'git with an alias is unresolved' => ['git -c alias.x=!rm x', []];

        yield 'an option git log does not list' => [
            'git log --no-such-option --oneline',
            [Action::Read, Action::VersionControl],
        ];

        yield 'git log writing its output' => [
            'git log --output=log.txt',
            [Action::Read, Action::Write, Action::VersionControl],
        ];

        yield 'git grep' => ['git grep -n needle -- src', [Action::Read, Action::VersionControl]];

        yield 'git rebase running a command' => ['git rebase -x "rm -rf build" main', []];

        yield 'git push --mirror' => [
            'git push --mirror origin',
            [Action::Read, Action::Write, Action::Delete, Action::Network, Action::VersionControl],
        ];

        yield 'git tag --list with a pattern' => ["git tag --list 'v1*'", [Action::Read, Action::VersionControl]];

        yield 'git tag of a name' => ['git tag v1', [Action::Read, Action::Write, Action::VersionControl]];

        yield 'git config of a value' => [
            'git config user.name Ada',
            [Action::Read, Action::Write, Action::VersionControl],
        ];

        yield 'docker exec takes the actions of its command' => [
            'docker exec -it web rm -f old.log',
            [Action::Delete, Action::ProcessControl],
        ];

        yield 'docker compose with a file' => ['docker compose -f dev.yml ps', [Action::Read]];

        yield 'docker compose exec with a file' => [
            'docker compose -f dev.yml exec -T web ls',
            [Action::Read, Action::ProcessControl],
        ];

        yield 'docker compose down' => ['docker compose down -v', [Action::Delete, Action::ProcessControl]];

        yield 'docker run with another entrypoint' => ['docker run --entrypoint rm alpine -rf /data', []];

        yield 'python running a test module' => ['python3 -m pytest -x tests', [Action::Read, Action::Verification]];

        yield 'nohup takes the actions of its command' => [
            'nohup rm -rf build',
            [Action::Delete, Action::ProcessControl],
        ];

        yield 'npm test' => ['npm test', [Action::Read, Action::Verification]];

        yield 'npm with a folder before its subcommand' => [
            'npm --prefix web run build',
            [Action::Read, Action::Write, Action::Build],
        ];

        yield 'apt-get with an answer before its subcommand' => [
            'apt-get -y install git',
            [Action::Write, Action::Network, Action::PackageInstall],
        ];

        yield 'sort writing its output' => ['sort -o sorted.txt names.txt', [Action::Read, Action::Write]];

        yield 'tar unpacking' => ['tar -xzf build.tgz', [Action::Write]];

        yield 'git fetch' => [
            'git fetch --all --prune',
            [Action::Read, Action::Write, Action::Network, Action::VersionControl],
        ];

        yield 'git push --force' => [
            'git push --force origin main',
            [Action::Read, Action::Write, Action::Network, Action::VersionControl],
        ];

        yield 'git push --delete' => [
            'git push --delete origin old',
            [Action::Read, Action::Write, Action::Delete, Action::Network, Action::VersionControl],
        ];

        yield 'git ls-remote' => ['git ls-remote origin', [Action::Read, Action::Network, Action::VersionControl]];

        yield 'git reset --hard' => [
            'git reset --hard HEAD~1',
            [Action::Read, Action::Write, Action::Edit, Action::Delete, Action::VersionControl],
        ];

        yield 'sudo elevates' => ['sudo -n ls -la', [Action::Read, Action::Elevate]];

        yield 'a background job controls a process' => ['sleep 5 &', [Action::ProcessControl]];
    }

    /**
     * Verifications and test runs.
     *
     * @return Generator<string, array{string}>
     */
    public static function verifications(): Generator
    {
        yield 'artisan test' => ['php artisan test --compact --filter Foo'];

        yield 'phpstan' => ['vendor/bin/phpstan analyse --memory-limit=1G'];

        yield 'pint check' => ['vendor/bin/pint --test'];

        yield 'vue-tsc' => ['vue-tsc --noEmit'];

        yield 'php8.3 spelling' => ['php8.3 artisan test'];
    }

    /**
     * @param  string  $source
     * @param  list<Action>  $actions
     */
    #[DataProvider('familyActions')]
    public function test_each_family_needs_its_declared_actions(string $source, array $actions): void
    {
        $classification = $this->classify($source);

        if ($actions === []) {
            $this->assertFalse($classification->isKnown(), $source);

            return;
        }

        $this->assertTrue($classification->isKnown(), $source);
        $this->assertSame($actions, $classification->actions(), $source);
    }

    #[DataProvider('verifications')]
    public function test_verifications_and_test_runs_verify_and_name_their_tool(string $source): void
    {
        $classification = $this->classify($source);

        $this->assertContains(Action::Verification, $classification->actions(), $source);
        $this->assertNotSame([], $classification->segments[0]->tools, $source);
    }

    public function test_an_unknown_option_on_a_verification_leaves_it_unknown(): void
    {
        $segment = $this->classify('vendor/bin/phpstan analyse --frobnicate')->segments[0];

        $this->assertSame([UnresolvedReason::UnknownOption], $segment->unresolved);
    }

    public function test_bare_interpreters_and_editors_are_not_known(): void
    {
        foreach (['php script.php', 'python run.py', 'node index.js', 'less file.txt', 'vim file.txt'] as $source) {
            $this->assertFalse($this->classify($source)->isKnown(), $source);
        }
    }

    /**
     * Commands that run a script or code the classifier does not read.
     *
     * @return Generator<string, array{string}>
     */
    public static function unseenSources(): Generator
    {
        yield 'a python script' => ['python3 -I build.py --all'];

        yield 'python code' => ["python3 -c 'print(1)'"];

        yield 'a node script' => ['node shot.cjs'];

        yield 'a php script' => ['php seed.php'];

        yield 'a package script' => ['npm run deploy'];

        yield 'keys typed in tmux' => ['tmux send-keys -t dev Enter'];

        yield 'a command on another machine' => ["ssh server 'rm -rf build'"];
    }

    #[DataProvider('unseenSources')]
    public function test_a_command_that_runs_unseen_source_is_left_unknown_for_that_reason(string $source): void
    {
        $segment = $this->classify($source)->segments[0];

        $this->assertSame([UnresolvedReason::InterpretedSource], $segment->unresolved);
    }

    /**
     * Lines that surely change no file.
     *
     * @return Generator<string, array{string}>
     */
    public static function readingLines(): Generator
    {
        yield 'a list of files' => ['ls -la src'];

        yield 'a chain behind the way into a folder' => ['cd src && cat notes.md && pwd'];

        yield 'a pipeline' => ['cat notes.md | grep -n TODO | sort -u | uniq -c | head -5'];

        yield 'a program by the path of its system' => ['/usr/bin/grep -c x notes.md'];

        yield 'numbered lines of a file' => ["sed -n '1,5p' notes.md"];

        yield 'the state of the repository' => ['git status --short && git log --oneline -5 && git diff --stat'];

        yield 'a search for names' => ["find . -name '*.php' -type f"];

        yield 'a search that hands on to a reader' => ['git ls-files | xargs grep -l needle'];

        yield 'its errors thrown away' => ['ls missing 2>/dev/null; cat notes.md 2>&1'];

        yield 'a line of its own shell' => ["bash -c 'ls -la'"];

        yield 'a subshell' => ['(cd src && ls)'];
    }

    #[DataProvider('readingLines')]
    public function test_a_line_whose_every_part_is_proven_to_read_only_reads(string $source): void
    {
        $this->assertTrue($this->classify($source)->isReadOnly(), $source);
    }

    /**
     * Lines that write, may write, or run what the rules cannot see.
     *
     * @return Generator<string, array{string}>
     */
    public static function linesThatCanWrite(): Generator
    {
        yield 'output into a file' => ['ls > files.txt'];

        yield 'output added to a file' => ['cat notes.md >> all.md'];

        yield 'errors into a file' => ['ls 2> errors.txt'];

        yield 'a redirect of a subshell' => ['(ls) > files.txt'];

        yield 'only a redirect' => ['> empty.txt'];

        yield 'tee in a pipeline' => ['cat notes.md | tee copy.md'];

        yield 'sed in place' => ["sed -i 's/a/b/' notes.md"];

        yield 'sed that writes what it finds' => ["sed -n 'w copy.md' notes.md"];

        yield 'sed that writes with a replacement' => ["sed 's/a/b/w copy.md' notes.md"];

        yield 'uniq into a second file' => ['uniq notes.md copy.md'];

        yield 'sort into a file' => ['sort -o notes.md notes.md'];

        yield 'an option the rules do not list' => ['sort --no-such-option notes.md'];

        yield 'git with its output in a file' => ['git log --output=log.txt'];

        yield 'git that changes the folder' => ['git checkout -- notes.md'];

        yield 'a script' => ['sh build.sh'];

        yield 'a script by its path' => ['./build.sh'];

        yield 'a program of the folder with a known name' => ['./grep x notes.md'];

        yield 'code of another language' => ['python3 -c "open(\'x\', \'w\')"'];

        yield 'awk that writes' => ["awk '{ print > \"copy.md\" }' notes.md"];

        yield 'a writer in the line of another shell' => ["bash -c 'ls; touch x'"];

        yield 'a writer in a subshell' => ['(ls; touch x)'];

        yield 'a writer in a substitution' => ['echo "$(touch x)"'];

        yield 'a writer in a process substitution' => ['cat <(touch x)'];

        yield 'a writer in a here document' => ["cat <<EOF\n\$(touch x)\nEOF"];

        yield 'a writer in the value of a variable' => ['A=$(touch x); ls'];

        yield 'a writer in the default of a variable' => ['echo ${A:=$(touch x)}'];

        yield 'a writer after a reader' => ['ls && touch x'];

        yield 'find that deletes' => ["find . -name '*.log' -delete"];

        yield 'find that writes its list' => ['find . -fprint list.txt'];

        yield 'find that runs a writer' => ['find . -exec touch {} +'];

        yield 'xargs that runs a writer' => ['ls | xargs touch'];

        yield 'a program named by a variable' => ['$TOOL notes.md'];

        yield 'a trap' => ["trap 'touch x' EXIT; ls"];

        yield 'eval' => ['eval "$LINE"'];

        yield 'another file read into the shell' => ['source env.sh; ls'];

        yield 'a program nobody knows' => ['frobnicate --list'];

        yield 'an alias' => ["alias ls='touch x'; ls"];

        yield 'another folder of programs' => ['PATH=$PWD/bin:$PATH ls'];

        yield 'another folder of programs behind env' => ['env PATH=bin ls'];

        yield 'a variable set by printf' => ['printf -v PATH bin; ls'];

        yield 'a writer in a sum' => ['echo $((1 + $(touch x)))'];

        yield 'a writer in the default of a variable in a here document' => ["cat <<EOF\n\${A:=\$(touch x)}\nEOF"];

        yield 'a program the environment names' => ['GIT_EXTERNAL_DIFF=./x git diff'];
    }

    #[DataProvider('linesThatCanWrite')]
    public function test_a_line_that_can_write_is_never_proven_to_only_read(string $source): void
    {
        $this->assertFalse($this->classify($source)->isReadOnly(), $source);
    }

    public function test_a_shell_running_a_line_takes_the_actions_of_that_line(): void
    {
        $classification = $this->classify("bash -c 'rm -f old.log && git status'");

        $this->assertSame('bash', $classification->segments[0]->program->get());
        $this->assertSame([Action::Read, Action::Delete, Action::VersionControl], $classification->actions());
    }

    public function test_find_runs_its_exec_command_and_deletes_with_delete(): void
    {
        $this->assertSame([Action::Read, Action::Delete], $this->classify("find . -name '*.log' -delete")->actions());
        $this->assertSame([Action::Read, Action::Delete], $this->classify('find . -exec rm {} \\;')->actions());
    }

    public function test_a_program_on_the_path_asked_only_for_its_version_reads(): void
    {
        $this->assertSame([Action::Read], $this->classify('python3 --version')->actions());
        $this->assertSame([Action::Read], $this->classify('rg --version')->actions());
        $this->assertFalse($this->classify('./build --version')->isKnown());
        $this->assertFalse($this->classify('python3 --version script.py')->isKnown());
    }

    public function test_an_assignment_that_changes_the_program_leaves_the_segment_unknown(): void
    {
        $segment = $this->classify('PATH=/tmp ls')->segments[0];

        $this->assertSame([UnresolvedReason::UnresolvedExecutable], $segment->unresolved);
    }

    /**
     * Edge cases of the first segment: the line, its program, why it is not known, and the actions of the line.
     *
     * @return Generator<string, array{string, string|null, list<UnresolvedReason>, list<Action>}>
     */
    public static function edgeCases(): Generator
    {
        yield 'env passes a harmless assignment' => ['env FOO=1 ls', 'env', [], [Action::Read]];

        yield 'env changing PATH is unknown' => [
            'env PATH=/tmp ls',
            'env',
            [UnresolvedReason::UnresolvedExecutable],
            [Action::Read],
        ];

        yield 'an unknown sudo option' => ['sudo -Z ls', 'sudo', [UnresolvedReason::UnknownWrapperOption], []];

        yield 'timeout skips its duration' => ['timeout 5 ls', 'timeout', [], [Action::Read, Action::ProcessControl]];

        yield 'xargs running a shell' => ['xargs bash -c ls', 'xargs', [UnresolvedReason::InterpretedSource], []];

        yield 'a shell running an expanding source' => [
            'bash -c "$CMD"',
            'bash',
            [UnresolvedReason::DynamicArgument],
            [],
        ];

        yield 'a shell running a script' => ['bash script.sh', 'bash', [UnresolvedReason::InterpretedSource], []];

        yield 'eval' => ['eval ls', 'eval', [UnresolvedReason::InterpretedSource], []];

        yield 'git passes --no-pager' => ['git --no-pager status', 'git', [], [Action::Read, Action::VersionControl]];

        yield 'git refuses another global option' => [
            'git --exec-path=/x status',
            'git',
            [UnresolvedReason::UnknownOption],
            [],
        ];

        yield 'a bundle of known flags' => ['ls -la', 'ls', [], [Action::Read]];

        yield 'a bundle with an unknown letter' => ['ls -lz', 'ls', [UnresolvedReason::UnknownOption], []];

        yield 'a valued option and its value' => ['head -n 5 notes.txt', 'head', [], [Action::Read]];

        yield 'a valued long option with =' => ['head --lines=5 notes.txt', 'head', [], [Action::Read]];

        yield 'a valued short option with its value attached' => ['head -n5 notes.txt', 'head', [], [Action::Read]];

        yield 'a numeric option' => ['head -5 notes.txt', 'head', [], [Action::Read]];

        yield 'an operand past the slots' => ['pwd extra', 'pwd', [UnresolvedReason::UnknownSubcommand], []];

        yield 'a program without rules' => ['frobnicate --x', 'frobnicate', [UnresolvedReason::UnknownProgram], []];

        yield 'an expanding program' => ['"$PROG" x', null, [UnresolvedReason::UnresolvedExecutable], []];

        yield 'another spelling of a program' => [
            'php8.3 artisan test',
            'php',
            [],
            [Action::Read, Action::Verification],
        ];

        yield 'a redirect to /dev/null touches no file' => ['ls > /dev/null', 'ls', [], [Action::Read]];

        yield 'a redirect to /dev/tcp opens a connection' => [
            'ls > /dev/tcp/example.com/80',
            'ls',
            [],
            [Action::Read, Action::Network],
        ];

        yield 'a redirect to another device is unknown' => [
            'ls > /dev/sda',
            'ls',
            [UnresolvedReason::UnsupportedSyntax],
            [Action::Read],
        ];

        yield 'a redirect to an expanding target is unknown' => [
            'ls > "$OUT"',
            'ls',
            [UnresolvedReason::DynamicArgument],
            [Action::Read],
        ];

        yield 'an input redirect reads' => ['wc -l < notes.txt', 'wc', [], [Action::Read]];
    }

    /**
     * @param  string  $source
     * @param  string|null  $program
     * @param  list<UnresolvedReason>  $unresolved
     * @param  list<Action>  $actions
     */
    #[DataProvider('edgeCases')]
    public function test_an_edge_case_classifies_as_expected(
        string $source,
        string|null $program,
        array $unresolved,
        array $actions,
    ): void {
        $classification = $this->classify($source);
        $segment = $classification->segments[0];

        $this->assertSame($program, $segment->program->getOrElse(null), $source);
        $this->assertSame($unresolved, $segment->unresolved, $source);
        $this->assertSame($actions, $classification->actions(), $source);
    }

    public function test_wrappers_nested_past_the_depth_limit_are_unknown(): void
    {
        $depth = ShellLimit::Depth->value + 1;
        $segment = $this->classify(str_repeat('timeout 1 ', $depth).'ls')->segments[0];

        $this->assertContains(UnresolvedReason::UnsupportedSyntax, $segment->unresolved);
    }

    public function test_xargs_with_no_command_runs_echo(): void
    {
        $segment = $this->classify('xargs')->segments[0];

        $this->assertSame('xargs', $segment->program->get());
        $this->assertTrue($segment->isKnown());
    }

    /**
     * What a bash line does.
     */
    private function classify(string $source): LineClassification
    {
        $line = $this->app->make(ShellLineReader::class)->read($source, ShellDialect::Bash);

        return $this->app->make(RuleBasedClassifier::class)->classify($line);
    }

    /**
     * Every complete case of the corpus, as decoded JSON.
     *
     * @return list<array<string, mixed>>
     */
    private function completeCases(): array
    {
        $lines = file(self::CASES, FILE_IGNORE_NEW_LINES) ?: [];
        $cases = array_map($this->decoded(...), $lines);

        return array_values(array_filter($cases, $this->isComplete(...)));
    }

    /**
     * What a case expects, in the journal's names and without the purpose the journal no longer keeps.
     *
     * @param  array<string, mixed>  $expected
     * @return array<string, mixed>
     */
    private function expectationOf(array $expected): array
    {
        return [
            'isKnown' => $expected['isKnown'],
            'actions' => $this->renamed($expected['classes']),
            'segments' => array_map($this->expectedSegment(...), $expected['segments']),
        ];
    }

    /**
     * What one segment of a case expects.
     *
     * @param  array<string, mixed>  $segment
     * @return array<string, mixed>
     */
    private function expectedSegment(array $segment): array
    {
        return [
            'program' => $segment['program'],
            'unresolved' => $this->renamed($segment['unresolved']),
            'tools' => $segment['tools'],
        ];
    }

    /**
     * What the classifier made of a line, in the shape of an expectation.
     *
     * @param  LineClassification  $classification
     * @return array<string, mixed>
     */
    private function summaryOf(LineClassification $classification): array
    {
        return [
            'isKnown' => $classification->isKnown(),
            'actions' => array_map($this->actionName(...), $classification->actions()),
            'segments' => array_map($this->segmentSummary(...), $classification->segments),
        ];
    }

    /**
     * One classified segment in the shape of an expectation.
     *
     * @param  SegmentClassification  $segment
     * @return array<string, mixed>
     */
    private function segmentSummary(SegmentClassification $segment): array
    {
        return [
            'program' => $segment->program->getOrElse(null),
            'unresolved' => array_map($this->reasonName(...), $segment->unresolved),
            'tools' => $segment->tools,
        ];
    }

    /**
     * The names with the journal's renames applied.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    private function renamed(array $names): array
    {
        return array_map($this->renamedName(...), $names);
    }

    /**
     * One name with the journal's rename applied.
     */
    private function renamedName(string $name): string
    {
        return self::RENAMED[$name] ?? $name;
    }

    /**
     * The name of an action.
     */
    private function actionName(Action $action): string
    {
        return $action->value;
    }

    /**
     * The name of a reason.
     */
    private function reasonName(UnresolvedReason $reason): string
    {
        return $reason->value;
    }

    /**
     * One decoded corpus line.
     *
     * @param  string  $line
     * @return array<string, mixed>
     */
    private function decoded(string $line): array
    {
        return json_decode($line, true);
    }

    /**
     * Whether a case reads as a complete line.
     *
     * @param  array<string, mixed>  $case
     * @return bool
     */
    private function isComplete(array $case): bool
    {
        return $case['expected']['outcome'] === LineOutcome::Complete->value;
    }
}
