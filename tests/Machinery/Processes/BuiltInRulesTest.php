<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\Processes\Data\ExplainedNodeData;
use App\Processes\Enums\ShellDialect;
use App\Processes\Explanations;
use App\Shell\Data\ReaderReference;
use App\Shell\Enums\OutputRequirement;
use App\Shell\Enums\ShellClass;
use App\Shell\Enums\ShellType;
use App\Shell\Enums\UnresolvedType;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Processes\ClassifiesLines;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Core's built-in rules classify the common command families as they are declared.
 */
#[TestsMachinery(Explanations::class)]
final class BuiltInRulesTest extends TestCase
{
    use ClassifiesLines;
    use RefreshHookDatabase;

    private const string PHPSTAN_TOOL = 'tool phpstan';

    /**
     * @return iterable<string, array{string, list<ShellClass>}>
     */
    public static function familyClasses(): iterable
    {
        yield 'rg reads' => ['rg -n pattern src', [ShellClass::Read]];

        yield 'ls -la reads' => ['ls -la', [ShellClass::Read]];

        yield 'head -20 reads' => ['head -20 notes.txt', [ShellClass::Read]];

        yield 'sed -i edits' => ["sed -i 's/a/b/' file.txt", [ShellClass::Read, ShellClass::Edit]];

        yield 'sed prints' => ["sed -n '1,5p' file.txt", [ShellClass::Read]];

        yield 'id reads the user' => ['id -u', [ShellClass::Read]];

        yield 'test reads a file\'s state' => ['test -r /home/journal/.account/planted', [ShellClass::Read]];

        yield 'rm -f deletes' => ['rm -f old.log', [ShellClass::Delete]];

        yield 'mv moves' => ['mv a b', [ShellClass::Read, ShellClass::Write, ShellClass::Delete]];

        yield 'curl saving' => ['curl -o f https://example.com', [ShellClass::Write, ShellClass::Network]];

        yield 'curl fetching' => ['curl -fsSL https://example.com', [ShellClass::Network]];

        yield 'kill' => ['kill -9 123', [ShellClass::ProcessControl]];

        yield 'npm install' => [
            'npm install',
            [
                ShellClass::Read,
                ShellClass::Write,
                ShellClass::Delete,
                ShellClass::Network,
                ShellClass::PackageInstall,
            ],
        ];

        yield 'pint fixes' => ['vendor/bin/pint', [ShellClass::Read, ShellClass::Edit, ShellClass::Verification]];

        yield 'vite build' => ['vite build', [ShellClass::Read, ShellClass::Write, ShellClass::Build]];

        yield 'npx waits for task 770' => ['npx vite build', []];

        yield 'git status --short' => ['git status --short', [ShellClass::Read, ShellClass::VersionControl]];

        yield 'git -C dir log' => [
            'git -C sub --no-pager log --oneline -5',
            [ShellClass::Read, ShellClass::VersionControl],
        ];

        yield 'git branch --list' => ['git branch --list', [ShellClass::Read, ShellClass::VersionControl]];

        yield 'git branch topic' => [
            'git branch topic',
            [ShellClass::Read, ShellClass::Write, ShellClass::VersionControl],
        ];

        yield 'git branch -D topic' => [
            'git branch -D topic',
            [ShellClass::Read, ShellClass::Delete, ShellClass::VersionControl],
        ];

        yield 'git diff --ext-diff' => ['git diff --ext-diff', []];

        yield 'git -c is unresolved' => ['git -c core.pager=less log', []];

        yield 'git fetch' => [
            'git fetch --all --prune',
            [ShellClass::Read, ShellClass::Write, ShellClass::Network, ShellClass::VersionControl],
        ];

        yield 'git push --force' => [
            'git push --force origin main',
            [ShellClass::Read, ShellClass::Write, ShellClass::Network, ShellClass::VersionControl],
        ];

        yield 'git push --delete' => [
            'git push --delete origin old',
            [
                ShellClass::Read,
                ShellClass::Write,
                ShellClass::Delete,
                ShellClass::Network,
                ShellClass::VersionControl,
            ],
        ];

        yield 'git ls-remote' => [
            'git ls-remote origin',
            [ShellClass::Read, ShellClass::Network, ShellClass::VersionControl],
        ];

        yield 'git reset --hard' => [
            'git reset --hard HEAD~1',
            [
                ShellClass::Read,
                ShellClass::Write,
                ShellClass::Edit,
                ShellClass::Delete,
                ShellClass::VersionControl,
            ],
        ];
    }

    /**
     * @param  list<ShellClass>  $classes
     */
    #[DataProvider('familyClasses')]
    public function test_each_family_needs_its_declared_classes(string $line, array $classes): void
    {
        $classification = $this->classify($line);

        if ($classes === []) {
            $this->assertFalse($classification->isKnown(), $line);

            return;
        }

        $this->assertTrue($classification->isKnown(), $line);
        $this->assertSame($classes, $classification->requiredClasses()->classes, $line);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function checks(): iterable
    {
        yield 'artisan test' => ['php artisan test --compact --filter Foo'];

        yield 'phpstan' => ['vendor/bin/phpstan analyse --memory-limit=1G'];

        yield 'pint check' => ['vendor/bin/pint --test'];

        yield 'the judge' => ['.journal/plugins/code-commandments/bin/commandments-release judge --changes'];

        yield 'vue-tsc' => ['vue-tsc --noEmit'];

        yield 'php8.3 spelling' => ['php8.3 artisan test'];
    }

    #[DataProvider('checks')]
    public function test_checks_are_tests_and_checks_with_their_whole_output(string $line): void
    {
        $classification = $this->classify($line);
        $parts = $classification->parts;

        $this->assertTrue($classification->requiredClasses()->contains(ShellClass::Verification), $line);
        $this->assertSame(ShellType::Verification, $parts[0]->purpose, $line);
        $this->assertSame(OutputRequirement::Full, $parts[0]->outputRequirement(), $line);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function runnersBuildsAndChecks(): iterable
    {
        yield 'artisan test runs tests' => ['php artisan test --compact --filter Foo', true];

        yield 'phpunit runs tests' => ['vendor/bin/phpunit', true];

        yield 'vite build builds' => ['vite build', true];

        yield 'phpstan only checks' => ['vendor/bin/phpstan analyse --memory-limit=1G', false];

        yield 'vue-tsc only checks' => ['vue-tsc --noEmit', false];

        yield 'git status is ordinary' => ['git status --short', false];
    }

    #[DataProvider('runnersBuildsAndChecks')]
    public function test_a_test_runner_or_a_build_is_told_apart_from_a_check(string $line, bool $isTestOrBuild): void
    {
        $this->assertSame($isTestOrBuild, $this->classify($line)->parts[0]->isTestOrBuild(), $line);
    }

    public function test_explain_shows_a_check_as_tests_and_checks_with_its_contract_and_reader_state(): void
    {
        $explanation = $this->app->make(Explanations::class)->explain(
            'vendor/bin/phpstan analyse --no-progress',
            ShellDialect::Bash,
        );
        $part = array_values(
            array_filter($explanation->nodes, fn (ExplainedNodeData $node): bool => $node->purpose !== null),
        )[0];

        $this->assertSame(ShellClass::Verification->label(), $part->purpose);
        $this->assertContains(self::PHPSTAN_TOOL, $part->contract);
        $this->assertContains(ReaderReference::required()->label(), $part->contract);
    }

    public function test_an_unknown_option_on_a_check_never_runs_it_as_ordinary(): void
    {
        $unknown = $this->classify('vendor/bin/phpstan analyse --frobnicate')->unresolved()[0];

        $this->assertSame(UnresolvedType::UnknownOption, $unknown->type);
    }

    public function test_bare_interpreters_and_editors_are_never_read_defaults(): void
    {
        foreach (['php script.php', 'python run.py', 'node index.js', 'less file.txt', 'vim file.txt'] as $line) {
            $this->assertFalse($this->classify($line)->isKnown(), $line);
        }
    }
}
