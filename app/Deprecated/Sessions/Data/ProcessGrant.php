<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\ShellPatternSet;
use App\Deprecated\Shell\Enums\ShellClass;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What a profile declares its agents may run: allowed and refused command classes, the ceiling no allow goes past, and
 * allowed and refused exact patterns. A denial always beats an allow.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ProcessGrant extends Data
{
    public function __construct(
        public readonly ShellClassSet $allowed,
        public readonly ShellClassSet $refused,
        public readonly ShellClassSet $ceiling,
        public readonly ShellPatternSet $allowedPatterns,
        public readonly ShellPatternSet $refusedPatterns,
    ) {}

    /**
     * Every known class allowed, nothing refused: what a profile that may run anything declares.
     */
    public static function everything(): self
    {
        $commandClasses = ShellClassSet::of(...ShellClass::cases());

        return new self(
            $commandClasses,
            ShellClassSet::none(),
            $commandClasses,
            ShellPatternSet::of(),
            ShellPatternSet::of(),
        );
    }

    /**
     * Reading, version control and the journal, with a ceiling that never admits a write, edit, delete, process
     * control, privilege change, install, check or build.
     */
    public static function readingOnly(): self
    {
        return new self(
            ShellClassSet::of(ShellClass::Read, ShellClass::VersionControl, ShellClass::JournalOperation),
            ShellClassSet::of(ShellClass::PrivilegeChange),
            ShellClassSet::of(
                ShellClass::Read,
                ShellClass::VersionControl,
                ShellClass::JournalOperation,
                ShellClass::Network,
            ),
            ShellPatternSet::of(),
            ShellPatternSet::of(),
        );
    }

    public static function none(): self
    {
        return new self(
            ShellClassSet::none(),
            ShellClassSet::none(),
            ShellClassSet::none(),
            ShellPatternSet::of(),
            ShellPatternSet::of(),
        );
    }

    /**
     * Whether a command that writes, edits or deletes files, or installs a package, may run: allowed and not refused.
     */
    public function allowsFileChanges(): bool
    {
        return array_any(
            $this->allowed->classes,
            fn (ShellClass $class) => $class->isFileChange() && ! $this->refused->contains($class),
        );
    }

    public function without(ShellClassSet $classes, ShellPatternSet $patterns): self
    {
        return clone ($this, [
            'refused' => $this->refused->union($classes),
            'refusedPatterns' => $this->refusedPatterns->union($patterns),
        ]);
    }

    /**
     * Whether everything the other grants may run is within these grants: no class past this ceiling or allowed here,
     * every denial here kept, and no exact pattern this does not allow; anything it cannot prove is refused.
     */
    public function contains(self $other): bool
    {
        return $other->ceiling->isWithin($this->ceiling)
            && $other->allowed->isWithin($this->allowed)
            && $this->refused->isWithin($other->refused)
            && $other->allowedPatterns->isWithin($this->allowedPatterns)
            && $this->refusedPatterns->isWithin($other->refusedPatterns);
    }
}
