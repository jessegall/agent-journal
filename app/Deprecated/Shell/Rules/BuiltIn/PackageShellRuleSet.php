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
 * Package managers that install, update or remove dependencies: they reach the network and read, write and delete in
 * the project. Their script runners are not rules: a script is judged by what it runs.
 *
 * @deprecated
 */
final readonly class PackageShellRuleSet
{
    /**
     * @return list<ShellRule>
     */
    public function rules(): array
    {
        $install = ShellClassSet::of(
            ShellClass::PackageInstall,
            ShellClass::Read,
            ShellClass::Write,
            ShellClass::Delete,
            ShellClass::Network,
        );

        $npmOptions = [
            '--save-dev',
            '-D',
            '--save',
            '-S',
            '--no-save',
            '--global',
            '-g',
            '--legacy-peer-deps',
            '--ignore-scripts',
            '--production',
            '--omit=dev',
            '--silent',
            '--no-audit',
            '--no-fund',
            '--force',
        ];

        $composerOptions = [
            '--no-interaction',
            '-n',
            '--dev',
            '--no-dev',
            '--no-scripts',
            '-o',
            '--optimize-autoloader',
            '--prefer-dist',
            '--with-all-dependencies',
            '-W',
            '--with-dependencies',
            '-w',
            '--no-progress',
            '-q',
            '--quiet',
            '--ansi',
            '--no-ansi',
            '--no-install',
            '--update-with-dependencies',
        ];

        return $this->packageRules($install, $npmOptions, $composerOptions);
    }

    /**
     * @param  list<string>  $npmOptions
     * @param  list<string>  $composerOptions
     * @return list<ShellRule>
     */
    private function packageRules(ShellClassSet $install, array $npmOptions, array $composerOptions): array
    {
        $rules = [];

        foreach ([
            'npm' => [
                'install',
                'i',
                'ci',
                'update',
                'uninstall',
                'remove',
            ],
            'pnpm' => [
                'install',
                'i',
                'add',
                'remove',
                'update',
            ],
            'composer' => [
                'install',
                'update',
                'require',
                'remove',
            ],
        ] as $program => $subcommands) {
            foreach ($subcommands as $subcommand) {
                $options = $program === 'composer' ? $composerOptions : $npmOptions;

                $programSpellings = ProgramSpelling::from(['family' => $program]);

                $withOptions = ArgumentGrammar::operands(OperandType::Name)->repeating()->withOptions(
                    ...array_map(fn (string $flag) => OptionGrammar::flag($flag), $options),
                );

                $rules[] = ShellRule::forProgram(
                    "core.{$program}.{$subcommand}",
                    $programSpellings,
                    [$subcommand],
                    $withOptions,
                    $install,
                );
            }
        }

        return $rules;
    }
}
