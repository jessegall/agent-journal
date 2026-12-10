<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Rules\BuiltIn;

use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Rules\BuiltIn\ReadingShellRuleSet;
use App\Deprecated\Shell\Rules\BuiltIn\FileShellRuleSet;
use App\Deprecated\Shell\Rules\BuiltIn\NetworkShellRuleSet;
use App\Deprecated\Shell\Rules\BuiltIn\ProcessShellRuleSet;
use App\Deprecated\Shell\Rules\BuiltIn\PackageShellRuleSet;
use App\Deprecated\Shell\Rules\BuiltIn\ValidateShellRuleSet;
use App\Deprecated\Shell\Rules\BuiltIn\BuildShellRuleSet;
use App\Deprecated\Shell\Rules\BuiltIn\GitShellRuleSet;
use App\Deprecated\Shell\Rules\BuiltIn\ToolShellRuleSet;

/**
 * Core's built-in command rules, active from the start: readers, file tools, network
 * tools, process control, package managers, tests and checks, builds and Git. Wrappers are declared apart, in
 * WrapperShellRuleSet, because they run a child rather than act alone.
 *
 * @deprecated
 */
final readonly class BuiltInShellRuleSet
{
    public function __construct(
        private ReadingShellRuleSet $reading = new ReadingShellRuleSet(),
        private FileShellRuleSet $files = new FileShellRuleSet(),
        private NetworkShellRuleSet $network = new NetworkShellRuleSet(),
        private ProcessShellRuleSet $processes = new ProcessShellRuleSet(),
        private PackageShellRuleSet $packages = new PackageShellRuleSet(),
        private ValidateShellRuleSet $validations = new ValidateShellRuleSet(),
        private BuildShellRuleSet $builds = new BuildShellRuleSet(),
        private GitShellRuleSet $git = new GitShellRuleSet(),
        private ToolShellRuleSet $tools = new ToolShellRuleSet(),
    ) {}

    /**
     * @return list<ShellRule>
     */
    public function rules(): array
    {
        $foundation = $this->foundationRules();
        $applications = $this->applicationRules();

        return [
            ...$foundation,
            ...$applications,
        ];
    }

    /** @return list<ShellRule> */
    private function foundationRules(): array
    {
        return [
            ...$this->reading->rules(),
            ...$this->files->rules(),
            ...$this->network->rules(),
            ...$this->processes->rules(),
        ];
    }

    /** @return list<ShellRule> */
    private function applicationRules(): array
    {
        return [
            ...$this->packages->rules(),
            ...$this->validations->rules(),
            ...$this->builds->rules(),
            ...$this->git->rules(),
            ...$this->tools->rules(),
        ];
    }
}
