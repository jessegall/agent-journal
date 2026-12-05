<?php

declare(strict_types=1);

namespace App\Shell\Rules\BuiltIn;

use App\Shell\Data\ShellRule;

/**
 * Core's built-in command rules, active from the start: readers, file tools, network
 * tools, process control, package managers, tests and checks, builds and Git. Wrappers are declared apart, in
 * WrapperShellRules, because they run a child rather than act alone.
 */
final readonly class BuiltInShellRules
{
    public function __construct(
        private ReadingShellRules $reading = new ReadingShellRules(),
        private FileShellRules $files = new FileShellRules(),
        private NetworkShellRules $network = new NetworkShellRules(),
        private ProcessShellRules $processes = new ProcessShellRules(),
        private PackageShellRules $packages = new PackageShellRules(),
        private CheckShellRules $checks = new CheckShellRules(),
        private BuildShellRules $builds = new BuildShellRules(),
        private GitShellRules $git = new GitShellRules(),
        private ToolShellRules $tools = new ToolShellRules(),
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
            ...$this->checks->rules(),
            ...$this->builds->rules(),
            ...$this->git->rules(),
            ...$this->tools->rules(),
        ];
    }
}
