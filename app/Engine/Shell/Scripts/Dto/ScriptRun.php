<?php

declare(strict_types=1);

namespace App\Engine\Shell\Scripts\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A script a shell line runs: the file that holds it, or how many lines the program written inside the line has.
 */
final readonly class ScriptRun
{
    /**
     * @param  Option<string>  $path  none for a program written inside the line
     * @param  int  $lineCount  the lines of that program that are not blank; 0 for a file
     * @param  bool  $isInContainer  whether it runs in a container, where its file may lie in another folder
     */
    private function __construct(
        public Option $path,
        public int $lineCount,
        public bool $isInContainer,
    ) {}

    /**
     * The run of a file.
     */
    public static function ofFile(string $path, bool $isInContainer): self
    {
        return new self(new Some($path), 0, $isInContainer);
    }

    /**
     * The run of a program the line itself holds.
     */
    public static function ofProgram(string $source, bool $isInContainer): self
    {
        $lineCount = preg_match_all('/^.*\S.*$/m', $source);

        return new self(new None(), (int) $lineCount, $isInContainer);
    }

    /**
     * Whether it runs the file at the path, given whole or from the root of the project. In a container the name of the
     * file is enough.
     */
    public function isOfFile(string $path): bool
    {
        return $this->path->filter(fn (string $own): bool => $this->isSameFile($own, $path))->isDefined();
    }

    /**
     * Whether the path of the run names the file.
     */
    private function isSameFile(string $own, string $path): bool
    {
        if ($own === $path || str_ends_with($own, "/{$path}")) {
            return true;
        }

        return $this->isInContainer && basename($own) === basename($path);
    }
}
