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
 * Programs that reach the network: curl always, writing a file when told to save one and
 * reading and writing when it uploads data; wget always saves what it fetches.
 *
 * @deprecated
 */
final readonly class NetworkShellRuleSet
{
    /**
     * @return list<ShellRule>
     */
    public function rules(): array
    {
        $networkWriteClasses = ShellClassSet::of(ShellClass::Network, ShellClass::Write);

        $curl = new ProgramSpelling('curl');

        return [
            ShellRule::forProgram(
                'core.curl.fetch',
                $curl,
                [],
                $this->curl(),
                ShellClassSet::of(ShellClass::Network),
            ),
            ShellRule::forProgram(
                'core.curl.save',
                $curl,
                [],
                $this->curl()->withOptions(OptionGrammar::valued(OperandType::Path, '-o', '--output')->required()),
                $networkWriteClasses,
            ),
            ShellRule::forProgram(
                'core.curl.save-remote-name',
                $curl,
                [],
                $this->curl()->withOptions(OptionGrammar::flag('-O', '--remote-name')->required()),
                $networkWriteClasses,
            ),
            ShellRule::forProgram(
                'core.curl.upload',
                $curl,
                [],
                $this->curl()->withOptions(
                    OptionGrammar::valued(OperandType::Text, '-d', '--data')->required(),
                    OptionGrammar::valued(OperandType::Text, '--data-raw'),
                    OptionGrammar::valued(OperandType::Text, '-F', '--form'),
                ),
                ShellClassSet::of(ShellClass::Network, ShellClass::Read, ShellClass::Write),
            ),
            ShellRule::forProgram('core.wget', new ProgramSpelling('wget'), [], ArgumentGrammar::operands(
                OperandType::Url,
            )->repeating()->withOptions(
                OptionGrammar::valued(OperandType::Path, '-O', '--output-document'),
                OptionGrammar::valued(
                    OperandType::Path,
                    '-P',
                    '--directory-prefix',
                ),
                OptionGrammar::flag('-q', '--quiet'),
                OptionGrammar::flag('-c', '--continue'),
                OptionGrammar::flag(
                    '-nv',
                    '--no-verbose',
                ),
                OptionGrammar::flag('--spider'),
            ), $networkWriteClasses),
        ];
    }

    /**
     * The options every curl form shares; saving and uploading options belong to their own forms.
     */
    private function curl(): ArgumentGrammar
    {
        return ArgumentGrammar::operands(OperandType::Url)->repeating()->withOptions(
            OptionGrammar::valued(
                OperandType::Text,
                '-X',
                '--request',
            ),
            OptionGrammar::valued(OperandType::Text, '-H', '--header'),
            OptionGrammar::valued(OperandType::Text, '-u', '--user'),
            OptionGrammar::valued(
                OperandType::Text,
                '-w',
                '--write-out',
            ),
            OptionGrammar::valued(OperandType::Count, '-m', '--max-time'),
            OptionGrammar::valued(
                OperandType::Text,
                '-A',
                '--user-agent',
            ),
            OptionGrammar::valued(
                OperandType::Count,
                '--connect-timeout',
            ),
            OptionGrammar::valued(OperandType::Count, '--retry'),
            OptionGrammar::flag('-s', '--silent'),
            OptionGrammar::flag(
                '-S',
                '--show-error',
            ),
            OptionGrammar::flag('-L', '--location'),
            OptionGrammar::flag('-f', '--fail'),
            OptionGrammar::flag('-I', '--head'),
            OptionGrammar::flag(
                '-v',
                '--verbose',
            ),
            OptionGrammar::flag(
                '-k',
                '--insecure',
            ),
            OptionGrammar::flag('-i', '--include'),
            OptionGrammar::flag('--compressed'),
        );
    }
}
