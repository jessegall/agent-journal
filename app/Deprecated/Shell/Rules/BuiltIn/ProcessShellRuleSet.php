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
 * Programs that control other processes: kill, wait and jobs.
 *
 * @deprecated
 */
final readonly class ProcessShellRuleSet
{
    /**
     * @return list<ShellRule>
     */
    public function rules(): array
    {
        $textOperands = ArgumentGrammar::operands(OperandType::Text);

        $control = ShellClassSet::of(ShellClass::ProcessControl);

        $program = new ProgramSpelling('kill');

        $withOptions = $textOperands->repeating()
            ->acceptingNumericOptions()->withOptions(
                OptionGrammar::valued(
                    OperandType::Text,
                    '-s',
                ),
                OptionGrammar::flag('-l'),
                OptionGrammar::flag('-TERM'),
                OptionGrammar::flag('-KILL'),
                OptionGrammar::flag('-INT'),
                OptionGrammar::flag('-HUP'),
            );

        return [
            ShellRule::forProgram('core.kill', $program, [], $withOptions, $control),
            ShellRule::forProgram(
                'core.wait',
                new ProgramSpelling('wait'),
                [],
                $textOperands->repeating(),
                $control,
            ),
            ShellRule::forProgram(
                'core.jobs',
                new ProgramSpelling('jobs'),
                [],
                ArgumentGrammar::options(['-l', '-p']),
                $control,
            ),
        ];
    }
}
