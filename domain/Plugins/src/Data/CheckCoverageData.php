<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Models\PluginFinding;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * How far a check came, as its run keeps it: the rules it checked, the files it looked at, and the files and rules it
 * left out and why.
 */
final class CheckCoverageData extends JournalData
{
    /**
     * @param  list<string>  $checked  the rules
     * @param  list<SkippedRuleData>  $skipped
     * @param  list<string>  $files
     * @param  bool  $isComplete  whether it read every file with every rule it had to
     * @param  Option<string>  $checker
     * @param  Option<string>  $revision  the build of the checker
     * @param  Option<string>  $reason  why the check gave no report at all
     * @param  list<CheckedLanguageData>  $languages  what it read of each language; empty for a check of only some files
     * @param  Option<string>  $work  the checker's own line of how much it read and judged, and how much it remembered
     */
    public function __construct(
        public readonly array $checked,
        #[DataCollectionOf(SkippedRuleData::class)]
        public readonly array $skipped,
        public readonly array $files,
        public readonly bool $isComplete,
        public readonly Option $checker,
        public readonly Option $revision,
        public readonly Option $reason,
        #[DataCollectionOf(CheckedLanguageData::class)]
        public readonly array $languages,
        public readonly Option $work = new None(),
    ) {}

    /**
     * That of a check that gave no report, for the reason.
     *
     * @param  string  $reason
     * @param  list<string>  $files  those it left out
     * @return self
     */
    public static function withoutReport(string $reason, array $files = []): self
    {
        return self::from([
            'skipped' => array_map(SkippedRuleData::ofFile(?, $reason), $files),
            'reason' => $reason,
        ]);
    }

    /**
     * That of all batches together. What several left out is in it once, as every batch names the rules it left out for
     * all files.
     *
     * @param  non-empty-list<self>  $batches
     * @return self
     */
    public static function joined(array $batches): self
    {
        $skipped = [];

        foreach (array_merge(...array_column($batches, 'skipped')) as $item) {
            $skipped[$item->identity()] = $item;
        }

        $reported = array_find($batches, static fn (self $batch): bool => $batch->reason->isEmpty()) ?? $batches[0];
        $checked = array_merge(...array_column($batches, 'checked'));

        return clone ($reported, [
            'checked' => array_values(array_unique($checked)),
            'skipped' => array_values($skipped),
            'files' => array_merge(...array_column($batches, 'files')),
            'isComplete' => array_all($batches, static fn (self $batch): bool => $batch->isComplete),
            'reason' => new None(),
        ]);
    }

    /**
     * The same, without the rules.
     *
     * @param  list<string>  $rules
     * @return self
     */
    public function withoutRules(array $rules): self
    {
        return clone ($this, ['checked' => array_values(array_diff($this->checked, $rules))]);
    }

    /**
     * The same, with what the checker printed beside its report: its line of work, and why each rule stopped.
     */
    public function withPrinted(string $errors): self
    {
        $work = Option::fromValue(Str::match('/^\W*(read \d+ files .*?)\s*$/mu', $errors))->filter(filled(...));

        $skipped = array_map(
            static fn (SkippedRuleData $item): SkippedRuleData => $item->explainedBy($errors),
            $this->skipped,
        );

        return clone ($this, [
            'work' => $work,
            'skipped' => $skipped,
        ]);
    }

    /**
     * The same, which also left this out.
     */
    public function withSkipped(SkippedRuleData $skipped): self
    {
        return clone ($this, ['skipped' => [$skipped, ...$this->skipped]]);
    }

    /**
     * How many files the check read: those of each language, or those it was given.
     */
    public function readFileCount(): int
    {
        if ($this->languages === []) {
            return count($this->files);
        }

        return array_sum(array_column($this->languages, 'files'));
    }

    /**
     * Whether nothing is known of how far the check came.
     */
    public function isBlank(): bool
    {
        return $this->checked === [] && $this->skipped === [];
    }

    /**
     * The rules it checked and did not miss anywhere.
     *
     * @return Collection<int, string>
     */
    public function judgedRules(): Collection
    {
        return new Collection($this->checked)->diff($this->missedRuleCodes())->values();
    }

    /**
     * The ids of the rules that meant to look at a file or the project and did not, each once.
     *
     * @return Collection<int, string>
     */
    public function missedRuleCodes(): Collection
    {
        $rules = $this->missedRules()->flatMap(static fn (SkippedRuleData $skipped): array => [...$skipped->rule]);

        return $rules->unique();
    }

    /**
     * The files no rule looked at, by the reason, the reason with the most files first.
     *
     * @return Collection<array-key, Collection<int, string>>
     */
    public function missedFiles(): Collection
    {
        return new Collection($this->skipped)
            ->filter(static fn (SkippedRuleData $skipped): bool => $skipped->isWholeFile())
            ->groupBy(static fn (SkippedRuleData $skipped): string => $skipped->reason->getOrElse(''))
            ->map(self::pathsOf(...))
            ->sortByDesc(static fn (Collection $files): int => $files->count());
    }

    /**
     * How many files no rule looked at.
     */
    public function missedFileCount(): int
    {
        return $this->missedFiles()->flatten()->count();
    }

    /**
     * The folders it meant to look in and looked at no file of.
     *
     * @return Collection<int, string>
     */
    public function missedFolders(): Collection
    {
        $checked = array_map(PluginFinding::folderOf(...), $this->files);

        $folders = $this->missedFiles()->flatten()->map(PluginFinding::folderOf(...));

        return $folders->unique()->diff($checked)->sort()->values();
    }

    /**
     * The rules that meant to look at a file or the project and did not.
     *
     * @return Collection<int, SkippedRuleData>
     */
    public function missedRules(): Collection
    {
        return new Collection($this->skipped)
            ->filter(static fn (SkippedRuleData $skipped): bool => ! $skipped->isWholeFile() && $skipped->isMissed())
            ->values();
    }

    /**
     * The rules that do not count for the project.
     *
     * @return Collection<int, SkippedRuleData>
     */
    public function leftOutRules(): Collection
    {
        return new Collection($this->skipped)
            ->reject(static fn (SkippedRuleData $skipped): bool => $skipped->isWholeFile() || $skipped->isMissed())
            ->values();
    }

    /**
     * The files that were left out.
     *
     * @param  Collection<int, SkippedRuleData>  $skipped
     * @return Collection<int, string>
     */
    private static function pathsOf(Collection $skipped): Collection
    {
        return $skipped->flatMap(static fn (SkippedRuleData $item): array => [...$item->file]);
    }

    /**
     * What it read of each language, on one line; nothing when it named none.
     *
     * @return list<string>
     */
    public function languageLines(): array
    {
        $lines = array_map(
            static fn (CheckedLanguageData $read): string => $read->line(),
            $this->languages,
        );

        if ($lines === []) {
            return [];
        }

        return [implode(' · ', $lines)];
    }
}
