<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Manifests;

use Domain\Core\Agents\Contracts\ManifestReader;
use Override;

/**
 * The scripts and tasks of a Python project, each run by the tool that declares it.
 */
final readonly class PyprojectReader implements ManifestReader
{
    /**
     * What runs the commands of each table.
     */
    private const array RUNNERS = [
        'project.scripts' => [],
        'tool.poetry.scripts' => ['poetry', 'run'],
        'tool.poe.tasks' => ['poe'],
        'tool.pdm.scripts' => ['pdm', 'run'],
        'tool.hatch.envs.default.scripts' => ['hatch', 'run'],
        'tool.taskipy.tasks' => ['task'],
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileName(): string
    {
        return 'pyproject.toml';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandsIn(string $text): array
    {
        $tables = TomlDocument::read($text);
        $commands = [];

        foreach (self::RUNNERS as $table => $runner) {
            foreach ($tables->keysOf($table) as $name) {
                $commands[] = implode(' ', [...$runner, $name]);
            }
        }

        return $commands;
    }
}
