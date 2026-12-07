<?php

declare(strict_types=1);

namespace App\Shell\Rules\BuiltIn;

use App\Shell\Data\ArgumentGrammar;
use App\Shell\Data\OptionGrammar;
use App\Shell\Data\ProgramSpelling;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellRule;
use App\Shell\Enums\OperandType;
use App\Shell\Enums\ShellClass;
use App\Shell\Enums\ShellType;
use App\Shell\Enums\ToolType;

/**
 * Tests and checks: one purpose, Verification, for test runners, static analysis, the formatter, the commandments judge
 * and type checks, each keeping its whole output. A read-only check differs from a fixing formatter by its classes; an
 * unlisted option leaves the command unknown.
 */
final readonly class CheckShellRuleSet
{
    private const array TOOLS = [
        'core.php.artisan-test' => ToolType::PhpUnit,
        'core.phpunit' => ToolType::PhpUnit,
        'core.pest' => ToolType::Pest,
        'core.phpstan.analyse' => ToolType::Phpstan,
        'core.phpstan.analyze' => ToolType::Phpstan,
        'core.pint.test' => ToolType::PintCheck,
        'core.pint.fix' => ToolType::PintFix,
        'core.commandments.judge' => ToolType::CommandmentsJudge,
        'core.vue-tsc' => ToolType::VueTsc,
        'core.tsc' => ToolType::Tsc,
    ];

    /**
     * @return list<ShellRule>
     */
    public function rules(): array
    {
        $noEmitOperands = ArgumentGrammar::optionWithOperands('--noEmit');

        $pathOperands = ArgumentGrammar::operands(OperandType::Path);
        $projectOption = OptionGrammar::valued(OperandType::Path, '-p', '--project');

        $read = ShellClassSet::of(ShellClass::Verification, ShellClass::Read);
        $fix = ShellClassSet::of(ShellClass::Verification, ShellClass::Read, ShellClass::Edit);
        $php = ProgramSpelling::php();
        $phpstan = ProgramSpelling::from(['family' => 'phpstan', 'spellings' => ['phpstan.phar']]);

        return [
            $this->check('core.php.artisan-test', $php, ['artisan', 'test'], $this->testRunner(), $read),
            $this->check(
                'core.phpunit',
                ProgramSpelling::from(['family' => 'phpunit', 'spellings' => ['phpunit.phar']]),
                [],
                $this->testRunner(),
                $read,
            ),
            $this->check('core.pest', new ProgramSpelling('pest'), [], $this->testRunner(), $read),
            $this->check(
                'core.phpstan.analyse',
                $phpstan,
                ['analyse'],
                $this->phpstan(),
                $read,
            ),
            $this->check(
                'core.phpstan.analyze',
                $phpstan,
                ['analyze'],
                $this->phpstan(),
                $read,
            ),
            $this->check(
                'core.pint.test',
                new ProgramSpelling('pint'),
                [],
                $this->pint()->withOptions(OptionGrammar::flag('--test')->required()),
                $read,
            ),
            $this->check('core.pint.fix', new ProgramSpelling('pint'), [], $this->pint(), $fix),
            $this->check(
                'core.php-cs-fixer.check',
                new ProgramSpelling('php-cs-fixer'),
                ['check'],
                $this->phpCsFixer(),
                $read,
            ),
            $this->check(
                'core.php-cs-fixer.fix',
                new ProgramSpelling('php-cs-fixer'),
                ['fix'],
                $this->phpCsFixer(),
                $fix,
            ),
            $this->check(
                'core.php.php-cs-fixer.check',
                $php,
                ['-d', 'memory_limit=1G', 'vendor/bin/php-cs-fixer', 'check'],
                $this->phpCsFixer(),
                $read,
            ),
            $this->check(
                'core.php.php-cs-fixer.fix',
                $php,
                ['-d', 'memory_limit=1G', 'vendor/bin/php-cs-fixer', 'fix'],
                $this->phpCsFixer(),
                $fix,
            ),
            $this->check(
                'core.php.resolver-constructors',
                $php,
                ['tools/refactoring/resolver-constructors.php'],
                $this->projectFixer(),
                $fix,
            ),
            $this->check(
                'core.php.guideline-code',
                $php,
                ['tools/refactoring/guideline-code.php'],
                $this->projectFixer(),
                $fix,
            ),
            $this->check(
                'core.php.relation-traits.check',
                $php,
                ['tools/refactoring/relation-traits.php'],
                ArgumentGrammar::none()->withOptions(OptionGrammar::flag('--check')->required()),
                $read,
            ),
            $this->check(
                'core.php.relation-traits.write',
                $php,
                ['tools/refactoring/relation-traits.php'],
                ArgumentGrammar::none()->withOptions(OptionGrammar::flag('--write')->required()),
                $fix,
            ),
            $this->check('core.commandments.judge', ProgramSpelling::from([
                'family' => 'commandments',
                'spellings' => ['commandments-release', 'commandments-go'],
            ]), ['judge'], $pathOperands->withOptions(
                OptionGrammar::flag('--changes'),
                OptionGrammar::flag('--changed-files'),
                OptionGrammar::valued(
                    OperandType::Revision,
                    '--branch',
                ),
                OptionGrammar::valued(OperandType::Name, '--sin'),
                OptionGrammar::valued(
                    OperandType::Text,
                    '--repent',
                ),
            ), $read),
            $this->check(
                'core.vue-tsc',
                new ProgramSpelling('vue-tsc'),
                [],
                $noEmitOperands->withOptions(
                    $projectOption,
                ),
                $read,
            ),
            $this->check(
                'core.tsc',
                new ProgramSpelling('tsc'),
                [],
                $noEmitOperands->withOptions(
                    $projectOption,
                ),
                $read,
            ),
            $this->check(
                'core.vp.check',
                new ProgramSpelling('vp'),
                ['check'],
                $pathOperands->repeating(),
                $read,
            ),
            $this->check(
                'core.vp.check-fix',
                new ProgramSpelling('vp'),
                ['check'],
                ArgumentGrammar::optionWithOperands('--fix', OperandType::Path)->repeating(),
                $fix,
            ),
            $this->check(
                'core.vp.test',
                new ProgramSpelling('vp'),
                ['test', 'run'],
                $pathOperands->repeating(),
                $read,
            ),
            $this->check('core.pytest', new ProgramSpelling('pytest'), [], $this->pytest(), $read),
            $this->check(
                'core.go.test',
                new ProgramSpelling('go'),
                ['test'],
                $pathOperands->repeating()->withOptions(
                    OptionGrammar::valued(OperandType::Pattern, '-run'),
                    OptionGrammar::flag('-v'),
                    OptionGrammar::flag('-race'),
                    OptionGrammar::valued(OperandType::Count, '-count'),
                ),
                $read,
            ),
            $this->check(
                'core.cargo.test',
                new ProgramSpelling('cargo'),
                ['test'],
                ArgumentGrammar::operands(OperandType::Pattern)->withOptions(
                    OptionGrammar::flag('--release'),
                    OptionGrammar::flag('-q'),
                ),
                $read,
            ),
            $this->check('core.yarn.test', new ProgramSpelling('yarn'), ['test'], ArgumentGrammar::none(), $read),
        ];
    }

    /**
     * @param  list<string>  $subcommands
     */
    private function check(
        string $id,
        ProgramSpelling $program,
        array $subcommands,
        ArgumentGrammar $arguments,
        ShellClassSet $classes,
    ): ShellRule {
        $tool = self::TOOLS[$id] ?? ToolType::Other;

        $rule = ShellRule::forCheck(
            $id,
            $program,
            $subcommands,
            $arguments,
            $classes,
            ShellType::Verification,
            $tool,
        );

        // A check that changes no file ends on its own, so its run may go on past the foreground deadline.
        if ($classes->contains(ShellClass::Edit)) {
            return $rule;
        }

        return $rule->timed();
    }

    private function testRunner(): ArgumentGrammar
    {
        return ArgumentGrammar::operands(OperandType::Path)->repeating()->withOptions(
            OptionGrammar::valued(
                OperandType::Pattern,
                '--filter',
            ),
            OptionGrammar::valued(
                OperandType::Name,
                '--testsuite',
            ),
            OptionGrammar::valued(OperandType::Name, '--group'),
            OptionGrammar::valued(OperandType::Count, '--processes'),
            OptionGrammar::valued(
                OperandType::Path,
                '-c',
                '--configuration',
            ),
            OptionGrammar::flag('--parallel'),
            OptionGrammar::flag('--recreate-databases'),
            OptionGrammar::flag('--compact'),
            OptionGrammar::flag('--stop-on-failure'),
            OptionGrammar::flag('--testdox'),
            OptionGrammar::flag('--coverage'),
            OptionGrammar::flag('--display-errors'),
            OptionGrammar::flag('--no-coverage'),
            OptionGrammar::flag('--teamcity'),
        );
    }

    private function phpstan(): ArgumentGrammar
    {
        return ArgumentGrammar::operands(OperandType::Path)->repeating()->withOptions(
            OptionGrammar::valued(OperandType::Text, '--memory-limit'),
            OptionGrammar::valued(
                OperandType::Path,
                '-c',
                '--configuration',
            ),
            OptionGrammar::valued(OperandType::Text, '-l', '--level'),
            OptionGrammar::valued(
                OperandType::Name,
                '--error-format',
            ),
            OptionGrammar::flag('--no-progress'),
            OptionGrammar::flag('--ansi'),
            OptionGrammar::flag('--no-ansi'),
        );
    }

    /**
     * The project's own code-style fixers, run after Pint by the lint scripts.
     */
    private function phpCsFixer(): ArgumentGrammar
    {
        return ArgumentGrammar::operands(OperandType::Path)->repeating()->withOptions(
            OptionGrammar::flag('--quiet'),
            OptionGrammar::flag('--dry-run'),
            OptionGrammar::valued(OperandType::Path, '--config'),
            OptionGrammar::valued(OperandType::Name, '--path-mode'),
        );
    }

    /**
     * A refactoring tool of the project the lint scripts run: it shows its edits, and makes them with --apply.
     */
    private function projectFixer(): ArgumentGrammar
    {
        return ArgumentGrammar::operands(OperandType::Path)->repeating()->withOptions(OptionGrammar::flag('--apply'));
    }

    private function pint(): ArgumentGrammar
    {
        return ArgumentGrammar::operands(OperandType::Path)->repeating()->withOptions(
            OptionGrammar::flag('--dirty'),
            OptionGrammar::flag('--parallel'),
            OptionGrammar::valued(
                OperandType::Name,
                '--format',
            ),
            OptionGrammar::valued(OperandType::Path, '--config'),
            OptionGrammar::flag('-v'),
        );
    }

    /**
     * The pytest options a check run may take: selection, stopping, verbosity and the report of failures.
     */
    private function pytest(): ArgumentGrammar
    {
        return ArgumentGrammar::operands(OperandType::Path)->repeating()->withOptions(
            OptionGrammar::valued(OperandType::Pattern, '-k'),
            OptionGrammar::valued(OperandType::Pattern, '-m'),
            OptionGrammar::valued(OperandType::Count, '--maxfail'),
            OptionGrammar::valued(OperandType::Text, '--tb'),
            OptionGrammar::flag('-x', '--exitfirst'),
            OptionGrammar::flag('-q', '--quiet'),
            OptionGrammar::flag('-v', '--verbose'),
            OptionGrammar::flag('-s'),
            OptionGrammar::flag('-rf'),
            OptionGrammar::flag('--lf', '--last-failed'),
        );
    }
}
