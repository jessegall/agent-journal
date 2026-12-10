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
use App\Deprecated\Shell\Enums\ShellType;
use App\Deprecated\Shell\Enums\ToolType;

/**
 * Builds: their own purpose, Build, with the whole output kept; generating types is a
 * build that writes, never a check.
 *
 * @deprecated
 */
final readonly class BuildShellRuleSet
{
    /**
     * @return list<ShellRule>
     */
    public function rules(): array
    {
        $watchFlag = OptionGrammar::flag('--watch');

        $modeOption = OptionGrammar::valued(OperandType::Name, '--mode');

        $build = ShellClassSet::of(ShellClass::Build, ShellClass::Read, ShellClass::Write);

        $program = new ProgramSpelling('vite');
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
                new ProgramSpelling('vite'),
                ['build'],
                ArgumentGrammar::none()->withOptions($modeOption, $watchFlag->required()),
                $build,
                ToolType::ViteBuild,
            ),
            $this->build(
                'core.vp.build',
                new ProgramSpelling('vp'),
                ['build'],
                ArgumentGrammar::none()->withOptions($modeOption),
                $build,
                ToolType::ViteBuild,
            ),
            $this->foregroundBuild(
                'core.vp.build-watch',
                new ProgramSpelling('vp'),
                ['build'],
                ArgumentGrammar::none()->withOptions($modeOption, $watchFlag->required()),
                $build,
                ToolType::ViteBuild,
            ),
            $this->build('core.pnpm.build', new ProgramSpelling('pnpm'), ['build'], ArgumentGrammar::none(), $build),
            $this->build('core.yarn.build', new ProgramSpelling('yarn'), ['build'], ArgumentGrammar::none(), $build),
            $this->build(
                'core.php.artisan-typescript-transform',
                ProgramSpelling::php(),
                ['artisan', 'typescript:transform'],
                ArgumentGrammar::none(),
                $build,
            ),
            $this->build(
                'core.php.artisan-client-manifest',
                ProgramSpelling::php(),
                ['artisan', 'journal:client-manifest'],
                ArgumentGrammar::none(),
                $build,
            ),
            $this->build(
                'core.php.artisan-wayfinder-generate',
                ProgramSpelling::php(),
                ['artisan', 'wayfinder:generate'],
                ArgumentGrammar::options(['--with-form']),
                $build,
            ),
            $this->build(
                'core.go.build',
                new ProgramSpelling('go'),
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
                new ProgramSpelling('cargo'),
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
        ProgramSpelling $program,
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
        ProgramSpelling $program,
        array $subcommands,
        ArgumentGrammar $arguments,
        ShellClassSet $classes,
        ToolType $tool = ToolType::Other,
    ): ShellRule {
        return ShellRule::forInspection(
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
