<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\ListPagePagerData;
use App\Http\Support\ListPageAddress;
use Domain\Plugins\Data\PluginFindingCountData;
use Domain\Plugins\Data\PluginFindingData;
use Domain\Plugins\Data\PluginFindingFileData;
use Domain\Plugins\Data\PluginFindingsData;
use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Dto\RuleBook;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;
use Domain\Plugins\Support\ChangedFileReader;
use Domain\Plugins\Support\FindingReader;
use Domain\Plugins\Support\RuleBookReader;
use Illuminate\Support\Collection;

/**
 * Reads the findings on the page of a check run: the ones the address narrows the list to, a page at a time, with the
 * counts that narrow it further.
 */
final readonly class RunFindingsReader
{
    /**
     * How many findings a page holds.
     */
    private const int PAGE_SIZE = 50;

    /**
     * The name in the address of the rule the list is narrowed to.
     */
    private const string RULE = 'rule';

    /**
     * The name in the address of the folder the list is narrowed to.
     */
    private const string FOLDER = 'folder';

    /**
     * The name in the address that narrows the list to the files changed since the check.
     */
    private const string CHANGED = 'changed';

    public function __construct(
        private FindingReader $findings,
        private ChangedFileReader $changedFiles,
        private ListPageAddress $address,
        private RuleBookReader $books,
    ) {}

    /**
     * The findings of the run the address asks for.
     */
    public function read(PluginCheckRun $run): PluginFindingsData
    {
        $rule = Option::fromValue($this->address->groupValue(self::RULE));
        $folder = Option::fromValue($this->address->groupValue(self::FOLDER));
        $isChanged = $this->address->groupValue(self::CHANGED) !== '';

        $changedFiles = $this->changedFilesOf($run);
        $filter = new FindingFilter($rule, $folder)->withFiles(Option::when($isChanged, $changedFiles));

        $book = $this->books->bookOf($run->release);
        $page = max(1, (int) $this->address->groupValue(ListPageAddress::PAGE));
        $found = $this->findings->pageOf($run, $filter, $page, self::PAGE_SIZE)->withQueryString();

        $rules = $this->findings->countsByRule($run, $filter->withEveryRule());
        $folders = $this->findings->countsByFolder($run, $filter->withEveryFolder());
        $changed = $this->findings->countOf($run, $filter->withFiles(new Some($changedFiles)));

        return PluginFindingsData::from([
            'total' => $run->findings_count,
            'listed' => $found->total(),
            'rules' => $this->countsOf(self::RULE, $rules, $book->nameOf(...)),
            'folders' => $this->countsOf(self::FOLDER, $folders, self::folderName(...)),
            'changed' => $this->countData(self::CHANGED, '1', __('plugins.frontend.plugin_findings.changed'), $changed),
            'files' => $this->filesOf($found->getCollection(), $book),
            'pager' => ListPagePagerData::fromPaginator($found),
        ]);
    }

    /**
     * The files changed since the check; none are looked for when it found nothing.
     *
     * @param  PluginCheckRun  $run
     * @return list<string>
     */
    private function changedFilesOf(PluginCheckRun $run): array
    {
        if ($run->findings_count === 0) {
            return [];
        }

        return $this->changedFiles->changedSince($run);
    }

    /**
     * The findings of the page by file.
     *
     * @param  Collection<int, PluginFinding>  $findings
     * @param  RuleBook  $book
     * @return list<PluginFindingFileData>
     */
    private function filesOf(Collection $findings, RuleBook $book): array
    {
        return $findings->groupBy('path')
            ->map(fn (Collection $inFile, string $path): PluginFindingFileData => PluginFindingFileData::from([
                'path' => Option::fromValue($path)->getOrElse(__('plugins.values.none')),
                'findings' => $inFile->map($this->findingOf(?, $book))->values()->all(),
            ]))
            ->values()
            ->all();
    }

    /**
     * The line of one finding.
     */
    private function findingOf(PluginFinding $finding, RuleBook $book): PluginFindingData
    {
        return PluginFindingData::from([
            'line' => $finding->line,
            'rule' => Option::fromValue($finding->rule)->map($book->nameOf(...)),
            'text' => Option::fromValue($finding->text),
        ]);
    }

    /**
     * The counts under a name of the address, each with its words.
     *
     * @param  string  $name
     * @param  array<array-key, int>  $counts
     * @param  callable(string): string  $wordsOf
     * @return list<PluginFindingCountData>
     */
    private function countsOf(string $name, array $counts, callable $wordsOf): array
    {
        $lines = [];

        foreach ($counts as $value => $count) {
            $label = $wordsOf((string) $value);

            $lines[] = $this->countData($name, (string) $value, $label, $count);
        }

        return $lines;
    }

    /**
     * One count, with the link that narrows the list to the value under the name, or takes it off.
     */
    private function countData(string $name, string $value, string $label, int $count): PluginFindingCountData
    {
        $isChosen = $this->address->groupValue($name) === $value;
        $chosen = $isChosen ? null : $value;

        return PluginFindingCountData::from([
            'label' => $label,
            'count' => $count,
            'href' => $this->address->linkWith([$name => $chosen, ListPageAddress::PAGE => null]),
            'isChosen' => $isChosen,
        ]);
    }

    /**
     * The folder as the page names it.
     */
    private static function folderName(string $folder): string
    {
        if ($folder === PluginFinding::NO_FOLDER) {
            return __('plugins.frontend.plugin_findings.no_folder');
        }

        return $folder;
    }
}
