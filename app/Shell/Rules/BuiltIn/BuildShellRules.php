<?php

declare(strict_types=1);

namespace App\Shell\Rules\BuiltIn;

use App\Shell\Data\ArgumentGrammar;
use App\Shell\Data\OptionGrammar;
use App\Shell\Data\ProgramSpellings;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellRule;
use App\Shell\Enums\OperandType;
use App\Shell\Enums\ShellClass;
use App\Shell\Enums\ShellType;
use App\Shell\Enums\ToolType;

/**
 * Builds: their own purpose, Build, with the whole output kept; generating types is a
 * build that writes, never a check.
 */
final readonly class BuildShellRules
{
    /**
     * @return list<ShellRule>
     */
    public function rules(): array
    {
        $watchFlag = OptionGrammar::flag('--watch');

        $modeOption = OptionGrammar::valued(OperandType::Name, '--mode');

        $build = ShellClassSet::of(ShellClass::Build, ShellClass::Read, ShellClass::Write);

        $program = new ProgramSpellings('vite');
        $withOptions = ArgumentGrammar::none()->withOptions($modeOption);

        return [
            $this->build(
                'core.vite.build',
                $program,
                ['build'],
                $withOptions,
                $build,
                ToolType::ViteBuild,
            ),
            $this->foregroundBuild(
                'core.vite.build-watch',
                new ProgramSpellings('vite'),
                ['build'],
                ArgumentGrammar::none()->withOptions($modeOption, $watchFlag->required()),
                $build,
                ToolType::ViteBuild,
            ),
            $this->build(
                'core.vp.build',
                new ProgramSpellings('vp'),
                ['build'],
                ArgumentGrammar::none()->withOptions($modeOption),
                $build,
                ToolType::ViteBuild,
            ),
            $this->foregroundBuild(
                'core.vp.build-watch',
                new ProgramSpellings('vp'),
                ['build'],
                ArgumentGrammar::none()->withOptions($modeOption, $watchFlag->required()),
                $build,
                ToolType::ViteBuild,
            ),
            $this->build('core.pnpm.build', new ProgramSpellings('pnpm'), ['build'], ArgumentGrammar::none(), $build),
            $this->build('core.yarn.build', new ProgramSpellings('yarn'), ['build'], ArgumentGrammar::none(), $build),
            $this->build(
                'core.php.artisan-typescript-transform',
                ProgramSpellings::php(),
                ['artisan', 'typescript:transform'],
                ArgumentGrammar::none(),
                $build,
            ),
            $this->build(
                'core.php.artisan-client-manifest',
                ProgramSpellings::php(),
                ['artisan', 'journal:client-manifest'],
                ArgumentGrammar::none(),
                $build,
            ),
            $this->build(
                'core.php.artisan-wayfinder-generate',
                ProgramSpellings::php(),
                ['artisan', 'wayfinder:generate'],
                ArgumentGrammar::options(['--with-form']),
                $build,
            ),
            $this->build(
                'core.go.build',
                new ProgramSpellings('go'),
                ['build'],
                ArgumentGrammar::operands(OperandType::Path)->repeating()->withOptions(
                    OptionGrammar::valued(OperandType::Path, '-o'),
                    OptionGrammar::flag('-a'),
                    OptionGrammar::flag('-v'),
                    OptionGrammar::flag('-race'),
                    OptionGrammar::flag('-trimpath'),
                ),
                $build,
            ),
            $this->build(
                'core.cargo.build',
                new ProgramSpellings('cargo'),
                ['build'],
                ArgumentGrammar::none()->withOptions(OptionGrammar::flag('--release')),
                $build,
            ),
        ];
    }

    /**
     * @param  list<string>  $subcommands
     */
    private function build(
        string $id,
        ProgramSpellings $program,
        array $subcommands,
        ArgumentGrammar $arguments,
        ShellClassSet $classes,
        ToolType $tool = ToolType::Other,
    ): ShellRule {
        // A one-shot build ends on its own, so its run may go on past the foreground deadline.
        return $this->foregroundBuild($id, $program, $subcommands, $arguments, $classes, $tool)->timed();
    }

    /**
     * A build the agent waits on in the foreground, such as one that keeps watching its files and has no natural end.
     *
     * @param  list<string>  $subcommands
     */
    private function foregroundBuild(
        string $id,
        ProgramSpellings $program,
        array $subcommands,
        ArgumentGrammar $arguments,
        ShellClassSet $classes,
        ToolType $tool = ToolType::Other,
    ): ShellRule {
        return ShellRule::forCheck(
            $id,
            $program,
            $subcommands,
            $arguments,
            $classes,
            ShellType::Build,
            $tool,
        );
    }
}
