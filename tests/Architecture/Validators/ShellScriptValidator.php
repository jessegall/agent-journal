<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\ShellScript;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The faults of the shell standard in a shell script: a header of at most three lines, a main of named steps called on
 * the last line, no comment longer than three lines, every variable a step sets local, and shell only. Each fault is
 * "<script's path from the project>:<fault>".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ShellScriptValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'shell-scripts:1';
    }

    public function fileNames(): array
    {
        return ['*.sh'];
    }

    public function paths(): array
    {
        return [
            base_path('.docker'),
            base_path('app'),
            base_path('resources'),
            base_path('scripts'),
            base_path('tests'),
            base_path('tools'),
            base_path('enable-updates.sh'),
            base_path('install.sh'),
        ];
    }

    public function collect(ParsedFile $file): array
    {
        $script = ShellScript::inCode($file->path, $file->code);
        $path = substr($file->path, strlen(base_path()) + 1);

        return array_map(fn (string $fault) => "{$path}:{$fault}", $script?->faults() ?? []);
    }

    public function message(): string
    {
        return 'Make each shell script follow the shell standard.';
    }
}
