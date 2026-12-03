<?php

declare(strict_types=1);

namespace App\Support\Rules;

use App\Shell\Data\ArgumentGrammar;
use App\Shell\Data\OptionGrammar;
use App\Shell\Data\ProgramSpellings;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellRule;
use App\Shell\Enums\OperandType;
use App\Shell\Enums\ShellClass;

/**
 * Programs that control other processes: kill, wait and jobs.
 */
final readonly class ProcessRules
{
    /**
     * @return list<ShellRule>
     */
    public function all(): array
    {
        $textOperands = ArgumentGrammar::operands(OperandType::Text);

        $control = ShellClassSet::of(ShellClass::ProcessControl);

        return [
            ShellRule::forProgram('core.kill', new ProgramSpellings('kill'), [], $textOperands->repeating()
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
                ), $control),
            ShellRule::forProgram(
                'core.wait',
                new ProgramSpellings('wait'),
                [],
                $textOperands->repeating(),
                $control,
            ),
            ShellRule::forProgram(
                'core.jobs',
                new ProgramSpellings('jobs'),
                [],
                ArgumentGrammar::options(['-l', '-p']),
                $control,
            ),
        ];
    }
}
