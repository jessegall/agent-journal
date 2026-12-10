<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Rules\BuiltIn;

use App\Deprecated\Bus\Dtos\WrapperRule;
use App\Deprecated\Shell\Data\OptionGrammar;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Enums\OperandType;
use App\Deprecated\Shell\Enums\ShellClass;

/**
 * Core's wrappers: programs whose child command is classified as its own command, each
 * with the options it accepts before that command.
 *
 * @deprecated
 */
final readonly class WrapperShellRuleSet
{
    /**
     * @return array<string, WrapperRule>
     */
    public function byFamily(): array
    {
        $processControlClasses = ShellClassSet::of(ShellClass::ProcessControl);
        $pFlag = OptionGrammar::flag('-p');

        $rules = [
            new WrapperRule(
                'env',
                [
                    OptionGrammar::flag('-i', '--ignore-environment'),
                    OptionGrammar::valued(OperandType::Name, '-u', '--unset'),
                ],
                ShellClassSet::none(),
                takesAssignments: true,
            ),
            new WrapperRule('command', [$pFlag], ShellClassSet::none()),
            new WrapperRule('builtin', [], ShellClassSet::none()),
            new WrapperRule(
                'sudo',
                [
                    OptionGrammar::valued(OperandType::Name, '-u', '--user'),
                    OptionGrammar::valued(OperandType::Name, '-g', '--group'),
                    OptionGrammar::flag('-E', '--preserve-env'),
                    OptionGrammar::flag('-n', '--non-interactive'),
                    OptionGrammar::flag('-H', '--set-home'),
                ],
                ShellClassSet::of(ShellClass::PrivilegeChange),
            ),
            new WrapperRule(
                'nice',
                [OptionGrammar::valued(OperandType::Count, '-n', '--adjustment')],
                $processControlClasses,
            ),
            new WrapperRule(
                'timeout',
                [
                    OptionGrammar::valued(OperandType::Text, '-s', '--signal'),
                    OptionGrammar::valued(OperandType::Text, '-k', '--kill-after'),
                    OptionGrammar::flag('--preserve-status'),
                    OptionGrammar::flag('--foreground'),
                ],
                $processControlClasses,
                leadingOperands: 1,
            ),
            new WrapperRule('exec', [], $processControlClasses),
            new WrapperRule('time', [$pFlag], ShellClassSet::none()),
            new WrapperRule('xargs', [
                OptionGrammar::flag('-0', '--null'),
                OptionGrammar::flag(
                    '-r',
                    '--no-run-if-empty',
                ),
                OptionGrammar::flag('-t', '--verbose'),
                OptionGrammar::valued(OperandType::Count, '-n', '--max-args'),
                OptionGrammar::valued(
                    OperandType::Count,
                    '-L',
                    '--max-lines',
                ),
                OptionGrammar::valued(
                    OperandType::Count,
                    '-P',
                    '--max-procs',
                ),
                OptionGrammar::valued(OperandType::Text, '-d', '--delimiter'),
                OptionGrammar::valued(OperandType::Text, '-I'),
            ], ShellClassSet::none()),
        ];

        $families = array_map(fn (WrapperRule $rule) => $rule->family, $rules);

        return array_combine($families, $rules);
    }
}
