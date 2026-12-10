<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Processes;

use App\Deprecated\Bus\Classification\CommandClassifier;
use App\Deprecated\Shell\Enums\OutputRequirement;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\Enums\ShellType;
use App\Deprecated\Shell\Enums\UnresolvedType;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Processes\ClassifiesLines;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Core's built-in rules classify the common command families as they are declared.
 */
#[TestsMachinery(CommandClassifier::class)]
final class CommandClassifierBuiltInRulesTest extends TestCase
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
        yield 'npx vite build' => ['npx vite build', []];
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
    public static function validations(): iterable
    {
        yield 'artisan test' => ['php artisan test --compact --filter Foo'];
        yield 'phpstan' => ['vendor/bin/phpstan analyse --memory-limit=1G'];
        yield 'pint check' => ['vendor/bin/pint --test'];
        yield 'the judge' => ['.journal/plugins/code-commandments/bin/commandments-release judge --changes'];
        yield 'vue-tsc' => ['vue-tsc --noEmit'];
        yield 'php8.3 spelling' => ['php8.3 artisan test'];
    }

    #[DataProvider('validations')]
    public function test_validations_are_tests_and_validations_with_their_whole_output(string $line): void
    {
        $classification = $this->classify($line);
        $segments = $classification->segments;

        $this->assertTrue($classification->requiredClasses()->contains(ShellClass::Verification), $line);
        $this->assertSame(ShellType::Verification, $segments[0]->purpose, $line);
        $this->assertSame(OutputRequirement::Full, $segments[0]->outputRequirement(), $line);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function runnersBuildsAndInspections(): iterable
    {
        yield 'artisan test runs tests' => ['php artisan test --compact --filter Foo', true];
        yield 'phpunit runs tests' => ['vendor/bin/phpunit', true];
        yield 'vite build builds' => ['vite build', true];
        yield 'phpstan only checks' => ['vendor/bin/phpstan analyse --memory-limit=1G', false];
        yield 'vue-tsc only checks' => ['vue-tsc --noEmit', false];
        yield 'git status is ordinary' => ['git status --short', false];
    }

    #[DataProvider('runnersBuildsAndInspections')]
    public function test_a_test_runner_or_a_build_is_notified_apart_from_a_validation(string $line, bool $isTestOrBuild): void
    {
        $this->assertSame($isTestOrBuild, $this->classify($line)->segments[0]->isTestOrBuild(), $line);
    }

    public function test_an_unknown_option_on_a_validation_never_runs_it_as_ordinary(): void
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
