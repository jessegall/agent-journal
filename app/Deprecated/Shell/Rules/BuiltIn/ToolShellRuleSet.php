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
 * The reviewed rules of developer tools: the GitHub CLI, Docker, Go, SQLite, SSH without a remote command, PHP's
 * options, the read verbs of npm and Composer, and Vitest. An unlisted option stays unknown, as do make, interpreters,
 * docker exec and remote commands.
 *
 * @deprecated
 */
final readonly class ToolShellRuleSet
{
    private const array GH_READS = [
        'pr' => [
            'view',
            'list',
            'diff',
            'checks',
            'status',
        ],
        'issue' => [
            'view',
            'list',
            'status',
        ],
        'run' => [
            'list',
            'view',
            'watch',
        ],
    ];

    private const array GH_WRITES = [
        'pr' => [
            'create',
            'comment',
            'edit',
            'close',
            'merge',
            'reopen',
        ],
        'issue' => [
            'create',
            'comment',
            'edit',
            'close',
            'reopen',
        ],
    ];

    /**
     * @return list<ShellRule>
     */
    public function rules(): array
    {
        $githubRules = $this->github();
        $dockerRules = $this->docker();
        $goRules = $this->go();
        $databasesRules = $this->databases();
        $packagesRules = $this->packages();

        return [
            ...$githubRules,
            ...$dockerRules,
            ...$goRules,
            ...$databasesRules,
            ...$packagesRules,
        ];
    }

    /**
     * @return list<ShellRule>
     */
    private function github(): array
    {
        $gh = new ProgramSpelling('gh');
        $read = ShellClassSet::of(ShellClass::Network, ShellClass::Read);
        $write = ShellClassSet::of(ShellClass::Network, ShellClass::Write);
        $rules = [];

        foreach (self::GH_READS as $group => $verbs) {
            foreach ($verbs as $verb) {
                $id = "core.gh.{$group}-{$verb}";

                $rules[] = ShellRule::forProgram($id, $gh, [$group, $verb], $this->ghReading(), $read);
            }
        }

        foreach (self::GH_WRITES as $group => $verbs) {
            foreach ($verbs as $verb) {
                $id = "core.gh.{$group}-{$verb}";

                $rules[] = ShellRule::forProgram($id, $gh, [$group, $verb], $this->ghWriting(), $write);
            }
        }

        $api = ArgumentGrammar::operands(OperandType::Text)->withOptions(
            OptionGrammar::valued(OperandType::Text, '--jq', '-q'),
            OptionGrammar::flag('--paginate'),
            OptionGrammar::valued(OperandType::Text, '-H', '--header'),
        );

        $rules[] = ShellRule::forProgram('core.gh.api-read', $gh, ['api'], $api, $read);

        return $rules;
    }

    private function ghReading(): ArgumentGrammar
    {
        return ArgumentGrammar::operands(OperandType::Text)->withOptions(
            OptionGrammar::valued(OperandType::Text, '--json'),
            OptionGrammar::valued(OperandType::Text, '--jq', '-q'),
            OptionGrammar::valued(OperandType::Count, '--limit', '-L'),
            OptionGrammar::valued(OperandType::Text, '--state', '-s'),
            OptionGrammar::valued(OperandType::Name, '--repo', '-R'),
            OptionGrammar::valued(OperandType::Branch, '--branch', '-b'),
            OptionGrammar::flag('--web', '-w'),
            OptionGrammar::flag('--log'),
            OptionGrammar::flag('--log-failed'),
            OptionGrammar::flag('--exit-status'),
        );
    }

    private function ghWriting(): ArgumentGrammar
    {
        return ArgumentGrammar::operands(OperandType::Text)->withOptions(
            OptionGrammar::valued(OperandType::Text, '--title', '-t'),
            OptionGrammar::valued(OperandType::Text, '--body', '-b'),
            OptionGrammar::valued(OperandType::Path, '--body-file', '-F'),
            OptionGrammar::valued(OperandType::Branch, '--base', '-B'),
            OptionGrammar::valued(OperandType::Branch, '--head', '-H'),
            OptionGrammar::valued(OperandType::Name, '--repo', '-R'),
            OptionGrammar::valued(OperandType::Text, '--label', '-l'),
            OptionGrammar::flag('--draft', '-d'),
            OptionGrammar::flag('--squash', '-s'),
            OptionGrammar::flag('--merge', '-m'),
            OptionGrammar::flag('--rebase', '-r'),
            OptionGrammar::flag('--delete-branch'),
        );
    }

    /**
     * Listing and logs only read; building and bringing services up start processes and write images.
     *
     * @return list<ShellRule>
     */
    private function docker(): array
    {
        $nameOperands = ArgumentGrammar::operands(OperandType::Name);

        $docker = new ProgramSpelling('docker');
        $read = ShellClassSet::of(ShellClass::Read);
        $process = ShellClassSet::of(ShellClass::ProcessControl, ShellClass::Write);

        $listing = $nameOperands->repeating()->withOptions(
            OptionGrammar::flag('-a', '--all'),
            OptionGrammar::flag('-q', '--quiet'),
            OptionGrammar::valued(OperandType::Text, '--format'),
        );

        $logs = $nameOperands->repeating()->withOptions(
            OptionGrammar::valued(OperandType::Count, '--tail', '-n'),
            OptionGrammar::valued(OperandType::Text, '--since'),
        );

        $build = ArgumentGrammar::operands(OperandType::Path)->withOptions(
            OptionGrammar::valued(OperandType::Name, '-t', '--tag'),
            OptionGrammar::valued(OperandType::Path, '-f', '--file'),
            OptionGrammar::flag('--no-cache'),
            OptionGrammar::valued(OperandType::Text, '--progress'),
        );

        $up = $nameOperands->repeating()->withOptions(
            OptionGrammar::flag('-d', '--detach'),
            OptionGrammar::flag('--build'),
        );

        return [
            ShellRule::forProgram('core.docker.ps', $docker, ['ps'], $listing, $read),
            ShellRule::forProgram('core.docker.logs', $docker, ['logs'], $logs, $read),
            ShellRule::forProgram('core.docker.images', $docker, ['images'], $listing, $read),
            ShellRule::forProgram('core.docker.build', $docker, ['build'], $build, $process),
            ShellRule::forProgram('core.docker.compose-ps', $docker, ['compose', 'ps'], $listing, $read),
            ShellRule::forProgram('core.docker.compose-logs', $docker, ['compose', 'logs'], $logs, $read),
            ShellRule::forProgram('core.docker.compose-build', $docker, ['compose', 'build'], $build, $process),
            ShellRule::forProgram('core.docker.compose-up', $docker, ['compose', 'up'], $up, $process),
        ];
    }

    /**
     * @return list<ShellRule>
     */
    private function go(): array
    {
        $go = new ProgramSpelling('go');
        $paths = ArgumentGrammar::operands(OperandType::Path)->repeating();
        $names = ArgumentGrammar::operands(OperandType::Name)->repeating();
        $vet = ShellClassSet::of(ShellClass::Verification, ShellClass::Read);
        $tidy = ShellClassSet::of(ShellClass::Network, ShellClass::Edit);
        $download = ShellClassSet::of(ShellClass::Network, ShellClass::Write);
        $read = ShellClassSet::of(ShellClass::Read);

        return [
            ShellRule::forInspection('core.go.vet', $go, ['vet'], $paths, $vet, ShellType::Verification, ToolType::Other),
            ShellRule::forProgram('core.go.mod-tidy', $go, ['mod', 'tidy'], ArgumentGrammar::none(), $tidy),
            ShellRule::forProgram('core.go.mod-download', $go, ['mod', 'download'], $paths, $download),
            ShellRule::forProgram('core.go.version', $go, ['version'], ArgumentGrammar::none(), $read),
            ShellRule::forProgram('core.go.env', $go, ['env'], $names, $read),
        ];
    }

    /**
     * SQLite reads with -readonly and may write without it; SSH logs in only without a remote command, which stays
     * unknown; PHP's own informational options only read.
     *
     * @return list<ShellRule>
     */
    private function databases(): array
    {
        $jsonFlag = OptionGrammar::flag('-json');

        $sqlite = new ProgramSpelling('sqlite3');
        $query = ArgumentGrammar::operands(OperandType::Path, OperandType::Text)->requiringAnOperand();
        $readOnly = $query->withOptions(OptionGrammar::flag('-readonly')->required(), $jsonFlag);

        $login = ArgumentGrammar::operands(OperandType::Name)->requiringAnOperand()->withOptions(
            OptionGrammar::valued(OperandType::Count, '-p'),
            OptionGrammar::valued(OperandType::Path, '-i'),
        );

        $configurationGrammar = ArgumentGrammar::none()->withOptions(
            OptionGrammar::flag('-v', '--version'),
            OptionGrammar::flag('-m'),
            OptionGrammar::flag('-i'),
            OptionGrammar::valued(OperandType::Path, '-l'),
        );

        $php = ProgramSpelling::php();
        $read = ShellClassSet::of(ShellClass::Read);

        return [
            ShellRule::forProgram('core.sqlite3.read', $sqlite, [], $readOnly, $read),
            ShellRule::forProgram(
                'core.sqlite3.write',
                $sqlite,
                [],
                $query->withOptions($jsonFlag),
                ShellClassSet::of(ShellClass::Read, ShellClass::Write),
            ),
            ShellRule::forProgram(
                'core.ssh.login',
                new ProgramSpelling('ssh'),
                [],
                $login,
                ShellClassSet::of(ShellClass::Network, ShellClass::ProcessControl),
            ),
            ShellRule::forProgram('core.php.information', $php, [], $configurationGrammar, $read),
        ];
    }

    /**
     * @return list<ShellRule>
     */
    private function packages(): array
    {
        $npm = new ProgramSpelling('npm');
        $composer = new ProgramSpelling('composer');
        $names = ArgumentGrammar::operands(OperandType::Name)->repeating()->withOptions(OptionGrammar::flag('--json'));
        $networkRead = ShellClassSet::of(ShellClass::Network, ShellClass::Read);
        $read = ShellClassSet::of(ShellClass::Read);

        $vitest = ArgumentGrammar::operands(OperandType::Path)->repeating()->withOptions(
            OptionGrammar::valued(OperandType::Pattern, '-t', '--testNamePattern'),
            OptionGrammar::valued(OperandType::Text, '--reporter'),
            OptionGrammar::flag('--coverage'),
        );

        $validation = ShellClassSet::of(ShellClass::Verification, ShellClass::Read);

        return [
            ShellRule::forProgram('core.npm.outdated', $npm, ['outdated'], $names, $networkRead),
            ShellRule::forProgram('core.npm.view', $npm, ['view'], $names, $networkRead),
            ShellRule::forProgram('core.npm.ls', $npm, ['ls'], $names, $read),
            ShellRule::forProgram('core.composer.outdated', $composer, ['outdated'], $names, $networkRead),
            ShellRule::forProgram('core.composer.show', $composer, ['show'], $names, $read),
            ShellRule::forInspection(
                'core.vitest.run',
                new ProgramSpelling('vitest'),
                ['run'],
                $vitest,
                $validation,
                ShellType::Verification,
                ToolType::Other,
            ),
        ];
    }
}
