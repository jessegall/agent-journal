<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Models\PluginFinding;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * How far a check came, as its run keeps it: the rules it checked, and the files and rules it left out and why. A report
 * is untrusted, so any part of an unknown shape is left out.
 */
final readonly class CheckCoverage
{
    /**
     * The reason of a rule that stopped, which left it unjudged although it meant to look.
     */
    private const string RULE_STOPPED = 'rule-failed';

    /**
     * @param  Collection<int, string>  $checkedRules
     * @param  Collection<int, SkippedRule>  $skipped
     * @param  Collection<int, string>  $files  those it looked at
     * @param  bool  $isComplete
     * @param  Option<string>  $reason  why the check gave no report at all
     */
    private function __construct(
        public Collection $checkedRules,
        private Collection $skipped,
        private Collection $files,
        public bool $isComplete,
        public Option $reason = new None(),
    ) {}

    /**
     * How many files it looked at.
     */
    public function checkedFiles(): int
    {
        return $this->files->count();
    }

    /**
     * The folders it meant to look in and looked at no file of.
     *
     * @return Collection<int, string>
     */
    public function missedFolders(): Collection
    {
        $checked = $this->files->map(PluginFinding::folderOf(...));

        return $this->missedFiles()->flatten()->map(PluginFinding::folderOf(...))->unique()->diff($checked)->sort()->values();
    }

    /**
     * The coverage a run keeps.
     *
     * @param  array<array-key, mixed>|null  $stored
     * @return self
     */
    public static function fromStored(array|null $stored): self
    {
        $kept = (array) $stored;
        $checked = new Collection(Arr::wrap(Arr::get($kept, 'checked')))->filter(is_string(?))->values();

        $skipped = new Collection(Arr::wrap(Arr::get($kept, 'skipped')))
            ->filter(is_array(?))
            ->map(SkippedRule::fromStored(...))
            ->values();

        $files = new Collection(Arr::wrap(Arr::get($kept, 'files')))->filter(is_string(?))->values();
        $reason = Option::fromValue(Arr::get($kept, 'reason'))->filter(is_string(...));

        return new self($checked, $skipped, $files, Arr::get($kept, 'isComplete') === true, $reason);
    }

    /**
     * Whether nothing is known of how far the check came.
     */
    public function isEmpty(): bool
    {
        return $this->checkedRules->isEmpty() && $this->skipped->isEmpty();
    }

    /**
     * The files no rule looked at, by the reason, the reason with the most files first.
     *
     * @return Collection<array-key, Collection<int, string>>
     */
    public function missedFiles(): Collection
    {
        return $this->skipped
            ->filter(static fn (SkippedRule $skipped): bool => $skipped->isWholeFile())
            ->groupBy(static fn (SkippedRule $skipped): string => $skipped->reason->getOrElse(''))
            ->map(static fn (Collection $files): Collection => $files->flatMap(
                static fn (SkippedRule $skipped): array => [...$skipped->file],
            ))
            ->sortByDesc(static fn (Collection $files): int => $files->count());
    }

    /**
     * The rules that meant to look at a file or the project and did not.
     *
     * @return Collection<int, SkippedRule>
     */
    public function missedRules(): Collection
    {
        return $this->skipped
            ->filter(static fn (SkippedRule $skipped): bool => ! $skipped->isWholeFile() && self::isMissed($skipped))
            ->values();
    }

    /**
     * The rules that do not count for the project.
     *
     * @return Collection<int, SkippedRule>
     */
    public function leftOutRules(): Collection
    {
        return $this->skipped
            ->reject(static fn (SkippedRule $skipped): bool => $skipped->isWholeFile() || self::isMissed($skipped))
            ->values();
    }

    /**
     * Whether the check meant to look at what was skipped: a file, or a rule that stopped.
     */
    private static function isMissed(SkippedRule $skipped): bool
    {
        return $skipped->file->isDefined() || $skipped->reason->isSameAs(new Some(self::RULE_STOPPED));
    }
}
