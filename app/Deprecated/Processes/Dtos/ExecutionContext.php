<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Enums\ShellDialect;
use Spatie\LaravelData\Dto;

/**
 * Where a command would run, as far as classification may trust it: the dialect, the working folder, the trusted
 * environment and project root, how program names resolve to executables, and the positional parameters. It never changes; each with-method returns a new context.
 *
 * @deprecated
 */
final class ExecutionContext extends Dto
{
    /**
     * @param  array<string, string>  $environment  the trusted environment variables
     * @param  array<string, string>  $programs  program name => resolved executable path
     * @param  list<string>  $positional  $1, $2 ... in order
     * @param  bool  $isPipefail  whether a pipeline fails when any member fails, not only the last
     * @param  int  $lastStatus  the status $? reads
     */
    public function __construct(
        public readonly ShellDialect $dialect,
        public readonly string $workingFolder,
        public readonly string $projectRoot,
        public readonly array $environment = [],
        public readonly array $programs = [],
        public readonly array $positional = [],
        public readonly bool $isPipefail = false,
        public readonly int $lastStatus = 0,
    ) {}

    /**
     * A bash context in a folder that is also its project root, as an admitted command or a request is scoped.
     */
    public static function inFolder(string $folder): self
    {
        return new self(ShellDialect::Bash, $folder, $folder);
    }

    public function withWorkingFolder(string $folder): self
    {
        return clone ($this, ['workingFolder' => $folder]);
    }

    public function inScratch(string $root): self
    {
        $prefix = $root.'/';
        $folders = explode('/', $this->workingFolder);
        $insideScratch = str_starts_with($this->workingFolder, $prefix) && ! in_array('..', $folders, true);

        return clone ($this, [
            'projectRoot' => $root,
            'workingFolder' => $insideScratch ? $this->workingFolder : $root,
        ]);
    }

    /**
     * @param  array<string, string>  $environment
     */
    public function withEnvironment(array $environment): self
    {
        return clone ($this, ['environment' => $environment]);
    }

    /**
     * @param  array<string, string>  $programs
     */
    public function withPrograms(array $programs): self
    {
        return clone ($this, ['programs' => $programs]);
    }

    /**
     * @param  list<string>  $positional
     */
    public function withPositional(array $positional): self
    {
        return clone ($this, ['positional' => $positional]);
    }

    public function withPipefail(bool $isPipefail): self
    {
        return clone ($this, ['isPipefail' => $isPipefail]);
    }

    public function withLastStatus(int $status): self
    {
        return clone ($this, ['lastStatus' => $status]);
    }
}
