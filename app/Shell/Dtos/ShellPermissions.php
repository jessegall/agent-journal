<?php

declare(strict_types=1);

namespace App\Shell\Dtos;

use App\Sessions\Data\ProcessGrants;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellPattern;
use App\Shell\Data\ShellPatternSet;
use Spatie\LaravelData\Dto;

/**
 * What one actor may run: allowed and refused classes, allowed and refused exact
 * patterns, and the declared ceiling that no allow goes past. A refused pattern or class beats every allow; an exact
 * allowed pattern admits a command its classes alone would not, within the ceiling.
 */
final class ShellPermissions extends Dto
{
    private function __construct(
        public readonly string $source,
        public readonly ShellClassSet $allowed,
        public readonly ShellClassSet $refused,
        public readonly ShellClassSet $ceiling,
        public readonly ShellPatternSet $allowedPatterns,
        public readonly ShellPatternSet $refusedPatterns,
        public readonly int $revision,
    ) {}

    /**
     * The permissions a declaration grants, named by where they come from, such as a profile revision.
     */
    public static function granted(string $source, ProcessGrants $grants): self
    {
        return new self(
            $source,
            $grants->allowed,
            $grants->refused,
            $grants->ceiling,
            $grants->allowedPatterns,
            $grants->refusedPatterns,
            1,
        );
    }

    public function allowing(ShellPattern ...$patterns): self
    {
        return clone ($this, ['allowedPatterns' => $this->allowedPatterns->union(ShellPatternSet::of(...$patterns))]);
    }

    /**
     * The permissions narrowed by revocations: their classes and patterns are refused from now on.
     */
    public function revoking(ShellClassSet $classes, ShellPatternSet $patterns): self
    {
        return clone ($this, [
            'refused' => $this->refused->union($classes),
            'refusedPatterns' => $this->refusedPatterns->union($patterns),
            'revision' => $this->revision + 1,
        ]);
    }

    /**
     * Whether a part with these classes and this argv may run.
     *
     * @param  list<string>  $argv
     */
    public function admits(ShellClassSet $classes, array $argv): bool
    {
        if ($this->refusedPatterns->matchesAny($argv) || $classes->sharesAnyWith($this->refused)) {
            return false;
        }

        if (! $classes->missingFrom($this->ceiling)->isEmpty()) {
            return false;
        }

        return $this->allowedPatterns->matchesAny($argv) || $classes->missingFrom($this->allowed)->isEmpty();
    }
}
