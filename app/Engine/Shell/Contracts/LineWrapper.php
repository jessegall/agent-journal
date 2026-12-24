<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Wrapping;
use App\Engine\Shell\Wrapping\Dto\WrappedLine;
use Illuminate\Container\Attributes\Bind;

/**
 * Rewrites a shell line so each segment that runs a program starts with the segment wrapper and its id, leaving the
 * rest of the line as the agent wrote it.
 */
#[Bind(Wrapping\LineWrapper::class)]
interface LineWrapper
{
    /**
     * The line rewritten with every segment that runs a program inside the wrapper; a line that is not complete is
     * left as it is, or gets one id for all of it.
     *
     * @param  ShellLine  $line
     * @param  bool  $fillsSecrets  whether the wrapper puts the value of a secret in the place of its token
     * @param  bool  $marksLine  whether a line that starts programs outside the wrapper, such as a loop, gets an id
     * @return WrappedLine
     */
    public function wrap(ShellLine $line, bool $fillsSecrets = true, bool $marksLine = false): WrappedLine;

    /**
     * Whether the line holds a token whose value is filled in as it runs.
     */
    public function hasTokens(ShellLine $line): bool;

    /**
     * The tokens the wrapper cannot fill in, since they stand outside the arguments of a program it runs: in
     * a loop, a subshell, a variable or the text a program reads.
     *
     * @param  ShellLine  $line
     * @return list<string>
     */
    public function unfilledTokensOf(ShellLine $line): array;
}
