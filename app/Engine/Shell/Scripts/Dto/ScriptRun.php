<?php

declare(strict_types=1);

namespace App\Engine\Shell\Scripts\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;

/**
 * A script a shell line runs: the file that holds it, or how many lines the program written inside the line has.
 */
final readonly class ScriptRun
{
    /**
     * @param  int  $lineCount  the lines of that program that are not blank; 0 for a file
     * @param  bool  $isInContainer  whether it runs in a container, where its file may lie in another folder
     * @param  bool  $hasPrecedingWrite  whether the same shell line wrote it before running it
     * @param  Option<string>  $path  none for a program written inside the line
     */
    private function __construct(
        public int $lineCount,
        public bool $isInContainer,
        public bool $hasPrecedingWrite = false,
        public Option $path = new None(),
    ) {}

    /**
     * The run of a file.
     */
    public static function ofFile(string $path, bool $isInContainer): self
    {
        return new self(0, $isInContainer, path: new Some($path));
    }

    /**
     * The run of a program the line itself holds.
     */
    public static function ofProgram(string $source, bool $isInContainer): self
    {
        $lineCount = preg_match_all('/^.*\S.*$/m', $source);

        return new self((int) $lineCount, $isInContainer);
    }

    /**
     * Whether it runs one of the files that are found by the name of the file it runs.
     *
     * @param  Closure(string): list<string>  $filesNamed
     * @return bool
     */
    public function isAmongNamed(Closure $filesNamed): bool
    {
        return $this->path
            ->map(static fn (string $path): array => $filesNamed(basename($path)))
            ->filter(fn (array $paths): bool => array_any($paths, $this->isOfFile(...)))
            ->isDefined();
    }

    /**
     * Whether it runs the file at the path, given whole or from the root of the project. In a container the name of the
     * file is enough.
     */
    public function isOfFile(string $path): bool
    {
        return $this->path->filter($this->isSameFile(?, $path))->isDefined();
    }

    /**
     * Marks a file run if an earlier segment wrote its path.
     *
     * @param  list<string>  $paths
     * @return self
     */
    public function afterWrites(array $paths): self
    {
        if (array_any($paths, $this->isOfFile(...))) {
            return new self($this->lineCount, $this->isInContainer, hasPrecedingWrite: true, path: $this->path);
        }

        return $this;
    }

    /**
     * Whether the path of the run names the file.
     */
    private function isSameFile(string $executedPath, string $path): bool
    {
        if ($executedPath === $path || str_ends_with($executedPath, "/{$path}")) {
            return true;
        }

        return $this->isInContainer && basename($executedPath) === basename($path);
    }
}
