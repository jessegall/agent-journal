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
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;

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
        yield 'mktemp -d writes' => [
            'mktemp -d -t build.XXXX',
            [
                Action::Write,
            ],
        ];

        yield 'git checkout of a path writes' => [
            'git checkout -- src/a.php',
            [
                Action::Read,
                Action::Write,
                Action::Edit,
                Action::Delete,
                Action::VersionControl,
            ],
        ];

        yield 'rg reads' => [
            'rg -n pattern src',
            [
                Action::Read,
            ],
        ];

        yield 'ls -la reads' => [
            'ls -la',
            [
                Action::Read,
            ],
        ];

        yield 'head -20 reads' => [
            'head -20 notes.txt',
            [
                Action::Read,
            ],
        ];

        yield 'sed -i edits' => [
            "sed -i 's/a/b/' file.txt",
            [
                Action::Read,
                Action::Edit,
            ],
        ];

        yield 'sed prints' => [
            "sed -n '1,5p' file.txt",
            [
                Action::Read,
            ],
        ];

        yield 'id reads the user' => [
            'id -u',
            [
                Action::Read,
            ],
        ];

        yield 'test reads a file state' => [
            'test -r /home/journal/.account/planted',
            [
                Action::Read,
            ],
        ];

        yield 'rm -f deletes' => [
            'rm -f old.log',
            [
                Action::Delete,
            ],
        ];

        yield 'mv moves' => [
            'mv a b',
            [
                Action::Read,
                Action::Write,
                Action::Delete,
            ],
        ];

        yield 'curl saving' => [
            'curl -o f https://example.com',
            [
                Action::Write,
                Action::Network,
            ],
        ];

        yield 'curl fetching' => [
            'curl -fsSL https://example.com',
            [
                Action::Network,
            ],
        ];

        yield 'kill' => [
            'kill -9 123',
            [
                Action::ProcessControl,
            ],
        ];

        yield 'npm install' => [
            'npm install',
            [
                Action::Read,
                Action::Write,
                Action::Delete,
                Action::Network,
                Action::PackageInstall,
            ],
        ];

        yield 'pint fixes' => [
            'vendor/bin/pint',
            [
                Action::Read,
                Action::Edit,
                Action::Verification,
            ],
        ];

        yield 'vite build' => [
            'vite build',
            [
                Action::Read,
                Action::Write,
                Action::Build,
            ],
        ];

        yield 'npx vite build' => [
            'npx vite build',
            [],
        ];

        yield 'git status --short' => [
            'git status --short',
            [
                Action::Read,
                Action::VersionControl,
            ],
        ];

        yield 'git -C dir log' => [
            'git -C sub --no-pager log --oneline -5',
            [
                Action::Read,
                Action::VersionControl,
            ],
        ];

        yield 'git branch --list' => [
            'git branch --list',
            [
                Action::Read,
                Action::VersionControl,
            ],
        ];

        yield 'git branch topic' => [
            'git branch topic',
            [
                Action::Read,
                Action::Write,
                Action::VersionControl,
            ],
        ];

        yield 'git branch -D topic' => [
            'git branch -D topic',
            [
                Action::Read,
                Action::Delete,
                Action::VersionControl,
            ],
        ];

        yield 'git diff --ext-diff' => [
            'git diff --ext-diff',
            [],
        ];

        yield 'git -c is unresolved' => [
            'git -c core.pager=less log',
            [],
        ];

        yield 'git fetch' => [
            'git fetch --all --prune',
            [
                Action::Read,
                Action::Write,
                Action::Network,
                Action::VersionControl,
            ],
        ];

        yield 'git push --force' => [
            'git push --force origin main',
            [
                Action::Read,
                Action::Write,
                Action::Network,
                Action::VersionControl,
            ],
        ];

        yield 'git push --delete' => [
            'git push --delete origin old',
            [
                Action::Read,
                Action::Write,
                Action::Delete,
                Action::Network,
                Action::VersionControl,
            ],
        ];

        yield 'git ls-remote' => [
            'git ls-remote origin',
            [
                Action::Read,
                Action::Network,
                Action::VersionControl,
            ],
        ];

        yield 'git reset --hard' => [
            'git reset --hard HEAD~1',
            [
                Action::Read,
                Action::Write,
                Action::Edit,
                Action::Delete,
                Action::VersionControl,
            ],
        ];

        yield 'sudo elevates' => [
            'sudo -n ls -la',
            [
                Action::Read,
                Action::Elevate,
            ],
        ];

        yield 'a background job controls a process' => [
            'sleep 5 &',
            [
                Action::ProcessControl,
            ],
        ];
    }

    /**
     * Verifications and test runs.
     *
     * @return Generator<string, array{string}>
     */
    public static function verifications(): Generator
    {
        yield 'artisan test' => [
            'php artisan test --compact --filter Foo',
        ];

        yield 'phpstan' => [
            'vendor/bin/phpstan analyse --memory-limit=1G',
        ];

        yield 'pint check' => [
            'vendor/bin/pint --test',
        ];

        yield 'vue-tsc' => [
            'vue-tsc --noEmit',
        ];

        yield 'php8.3 spelling' => [
            'php8.3 artisan test',
        ];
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
        foreach ([
            'php script.php',
            'python run.py',
            'node index.js',
            'less file.txt',
            'vim file.txt',
        ] as $source) {
            $this->assertFalse($this->classify($source)->isKnown(), $source);
        }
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
        yield 'env passes a harmless assignment' => [
            'env FOO=1 ls',
            'env',
            [],
            [
                Action::Read,
            ],
        ];

        yield 'env changing PATH is unknown' => [
            'env PATH=/tmp ls',
            'env',
            [
                UnresolvedReason::UnresolvedExecutable,
            ],
            [
                Action::Read,
            ],
        ];

        yield 'an unknown sudo option' => [
            'sudo -Z ls',
            'sudo',
            [
                UnresolvedReason::UnknownWrapperOption,
            ],
            [],
        ];

        yield 'timeout skips its duration' => [
            'timeout 5 ls',
            'timeout',
            [],
            [
                Action::Read,
                Action::ProcessControl,
            ],
        ];

        yield 'xargs running a shell' => [
            'xargs bash -c ls',
            'xargs',
            [
                UnresolvedReason::InterpretedSource,
            ],
            [],
        ];

        yield 'a shell running an expanding source' => [
            'bash -c "$CMD"',
            'bash',
            [
                UnresolvedReason::DynamicArgument,
            ],
            [],
        ];

        yield 'a shell running a script' => [
            'bash script.sh',
            'bash',
            [
                UnresolvedReason::InterpretedSource,
            ],
            [],
        ];

        yield 'eval' => [
            'eval ls',
            'eval',
            [
                UnresolvedReason::InterpretedSource,
            ],
            [],
        ];

        yield 'git passes --no-pager' => [
            'git --no-pager status',
            'git',
            [],
            [
                Action::Read,
                Action::VersionControl,
            ],
        ];

        yield 'git refuses another global option' => [
            'git --exec-path=/x status',
            'git',
            [
                UnresolvedReason::UnknownOption,
            ],
            [],
        ];

        yield 'a bundle of known flags' => [
            'ls -la',
            'ls',
            [],
            [
                Action::Read,
            ],
        ];

        yield 'a bundle with an unknown letter' => [
            'ls -lz',
            'ls',
            [
                UnresolvedReason::UnknownOption,
            ],
            [],
        ];

        yield 'a valued option and its value' => [
            'head -n 5 notes.txt',
            'head',
            [],
            [
                Action::Read,
            ],
        ];

        yield 'a valued long option with =' => [
            'head --lines=5 notes.txt',
            'head',
            [],
            [
                Action::Read,
            ],
        ];

        yield 'a valued short option with its value attached' => [
            'head -n5 notes.txt',
            'head',
            [],
            [
                Action::Read,
            ],
        ];

        yield 'a numeric option' => [
            'head -5 notes.txt',
            'head',
            [],
            [
                Action::Read,
            ],
        ];

        yield 'an operand past the slots' => [
            'pwd extra',
            'pwd',
            [
                UnresolvedReason::UnknownSubcommand,
            ],
            [],
        ];

        yield 'a program without rules' => [
            'frobnicate --x',
            'frobnicate',
            [
                UnresolvedReason::UnknownProgram,
            ],
            [],
        ];

        yield 'an expanding program' => [
            '"$PROG" x',
            null,
            [
                UnresolvedReason::UnresolvedExecutable,
            ],
            [],
        ];

        yield 'another spelling of a program' => [
            'php8.3 artisan test',
            'php',
            [],
            [
                Action::Read,
                Action::Verification,
            ],
        ];

        yield 'a redirect to /dev/null touches no file' => [
            'ls > /dev/null',
            'ls',
            [],
            [
                Action::Read,
            ],
        ];

        yield 'a redirect to /dev/tcp opens a connection' => [
            'ls > /dev/tcp/example.com/80',
            'ls',
            [],
            [
                Action::Read,
                Action::Network,
            ],
        ];

        yield 'a redirect to another device is unknown' => [
            'ls > /dev/sda',
            'ls',
            [
                UnresolvedReason::UnsupportedSyntax,
            ],
            [
                Action::Read,
            ],
        ];

        yield 'a redirect to an expanding target is unknown' => [
            'ls > "$OUT"',
            'ls',
            [
                UnresolvedReason::DynamicArgument,
            ],
            [
                Action::Read,
            ],
        ];

        yield 'an input redirect reads' => [
            'wc -l < notes.txt',
            'wc',
            [],
            [
                Action::Read,
            ],
        ];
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
