<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use App\Deprecated\Sessions\Data\ProcessGrant;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\ShellPatternSet;
use Spatie\LaravelData\Dto;

/**
 * What one actor may run: allowed and refused classes, allowed and refused exact
 * patterns, and the declared ceiling that no allow goes past. A refused pattern or class beats every allow; an exact
 * allowed pattern admits a command its classes alone would not, within the ceiling.
 *
 * @deprecated
 */
final class ShellPermission extends Dto
{
    private function __construct(
        public readonly string $source,
        public readonly ProcessGrant $grant,
        public readonly int $revision,
    ) {}

    /**
     * The permissions a declaration grants, named by where they come from, such as a profile revision.
     */
    public static function granted(string $source, ProcessGrant $grants): self
    {
        return new self($source, $grants, 1);
    }

    /**
     * The permissions narrowed by revocations: their classes and patterns are refused from now on.
     */
    public function revoking(ShellClassSet $classes, ShellPatternSet $patterns): self
    {
        return clone ($this, [
            'grant' => $this->grant->without($classes, $patterns),
            'revision' => $this->revision + 1,
        ]);
    }

    /**
     * Whether a segment with these classes and this argv may run.
     *
     * @param  list<string>  $argv
     */
    public function admits(ShellClassSet $classes, array $argv): bool
    {
        if ($this->isOutsideGrant($argv, $classes)) {
            return false;
        }

        return $this->grant->allowedPatterns->matchesAny($argv) || $classes->missingFrom($this->grant->allowed)->isEmpty();
    }

    /**
     * @param  list<string>  $argv
     */
    public function isInvocationRefused(array $argv): bool
    {
        return $this->grant->refusedPatterns->matchesAny($argv);
    }

    /** @param  list<string>  $argv */
    private function isOutsideGrant(array $argv, ShellClassSet $classes): bool
    {
        return $this->isInvocationRefused($argv) || $classes->sharesAnyWith($this->grant->refused)
            || ! $classes->missingFrom($this->grant->ceiling)->isEmpty();
    }
}
