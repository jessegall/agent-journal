<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Rules\BuiltIn;

use App\Deprecated\Shell\Data\ArgumentGrammar;
use App\Deprecated\Shell\Data\OptionGrammar;
use App\Deprecated\Shell\Data\ProgramSpelling;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Enums\OperandType;
use App\Deprecated\Shell\Enums\ShellClass;

/**
 * Programs that change files: cp reads and writes, mv also deletes its source, mkdir,
 * touch, chmod, ln, truncate and tee write, rm and rmdir delete, and sed reads or, with -i, edits. An option not listed
 * leaves the command unknown, never a weaker class.
 *
 * @deprecated
 */
final readonly class FileShellRuleSet
{
    /**
     * @return list<ShellRule>
     */
    public function rules(): array
    {
        $deleteClasses = ShellClassSet::of(ShellClass::Delete);

        $write = ShellClassSet::of(ShellClass::Write);

        $sedOptions = [
            OptionGrammar::valued(OperandType::Pattern, '-e', '--expression'),
            ...$this->flags('-n', '-E', '-r', '-s', '-u', '-z', '--quiet', '--silent', '--regexp-extended'),
        ];

        return [
            $this->rule(
                'cp',
                $this->paths(),
                ShellClassSet::of(ShellClass::Read, ShellClass::Write),
                '-r',
                '-R',
                '-a',
                '-f',
                '-i',
                '-n',
                '-p',
                '-v',
                '-u',
                '-L',
                '-P',
                '--recursive',
                '--force',
                '--archive',
            ),
            $this->rule(
                'mv',
                $this->paths(),
                ShellClassSet::of(ShellClass::Read, ShellClass::Write, ShellClass::Delete),
                '-f',
                '-i',
                '-n',
                '-v',
                '-u',
                '--force',
            ),
            $this->rule(
                'mkdir',
                $this->paths()->withOptions(OptionGrammar::valued(OperandType::Text, '-m', '--mode')),
                $write,
                '-p',
                '-v',
                '--parents',
            ),
            $this->rule(
                'touch',
                $this->paths()->withOptions(
                    OptionGrammar::valued(OperandType::Text, '-t'),
                    OptionGrammar::valued(OperandType::Text, '-d', '--date'),
                    OptionGrammar::valued(OperandType::Path, '-r', '--reference'),
                ),
                $write,
                '-a',
                '-m',
                '-c',
            ),
            $this->rule(
                'chmod',
                ArgumentGrammar::operands(
                    OperandType::Text,
                    OperandType::Path,
                )->repeating()->endingOptionsAtDoubleDash(),
                $write,
                '-R',
                '-v',
                '-f',
                '--recursive',
            ),
            $this->rule('ln', $this->paths(), $write, '-s', '-f', '-n', '-v', '-r', '-sf', '--symbolic', '--force'),
            $this->rule(
                'truncate',
                $this->paths()->withOptions(OptionGrammar::valued(OperandType::Text, '-s', '--size')),
                $write,
                '-c',
                '--no-create',
            ),
            $this->rule('tee', $this->paths(), $write, '-a', '-i', '--append'),
            $this->rule(
                'rm',
                $this->paths(),
                $deleteClasses,
                '-r',
                '-R',
                '-f',
                '-i',
                '-v',
                '-d',
                '-I',
                '--recursive',
                '--force',
                '--dir',
                '--verbose',
            ),
            $this->rule(
                'rmdir',
                $this->paths(),
                $deleteClasses,
                '-p',
                '-v',
                '--parents',
                '--ignore-fail-on-non-empty',
            ),
            ShellRule::forProgram(
                'core.php.artisan-config-clear',
                ProgramSpelling::php(),
                ['artisan', 'config:clear'],
                ArgumentGrammar::options(['--ansi', '--no-ansi']),
                $deleteClasses,
            ),
            ShellRule::forProgram(
                'core.sed.print',
                new ProgramSpelling('sed'),
                [],
                ArgumentGrammar::operands(
                    OperandType::Pattern,
                    OperandType::Path,
                )->repeating()->endingOptionsAtDoubleDash()->withOptions(...$sedOptions),
                ShellClassSet::of(ShellClass::Read),
            ),
            ShellRule::forProgram(
                'core.sed.in-place',
                new ProgramSpelling('sed'),
                [],
                ArgumentGrammar::optionWithOperands(
                    '-i',
                    OperandType::Pattern,
                    OperandType::Path,
                )->repeating()->endingOptionsAtDoubleDash()->withOptions(...$sedOptions),
                ShellClassSet::of(ShellClass::Read, ShellClass::Edit),
            ),
        ];
    }

    private function rule(
        string $program,
        ArgumentGrammar $arguments,
        ShellClassSet $classes,
        string ...$flags,
    ): ShellRule {
        $programSpellings = ProgramSpelling::from(['family' => $program]);
        $withOptions = $arguments->withOptions(...$this->flags(...$flags));

        return ShellRule::forProgram(
            "core.{$program}",
            $programSpellings,
            [],
            $withOptions,
            $classes,
        );
    }

    private function paths(): ArgumentGrammar
    {
        return ArgumentGrammar::operands(OperandType::Path)->repeating()->endingOptionsAtDoubleDash();
    }

    /**
     * @return list<OptionGrammar>
     */
    private function flags(string ...$names): array
    {
        return array_values(array_map(fn (string $name) => OptionGrammar::flag($name), $names));
    }
}
