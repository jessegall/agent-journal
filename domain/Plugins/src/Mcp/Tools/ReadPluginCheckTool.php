<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\JournalTool;
use Domain\Plugins\Dto\CheckCoverage;
use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Dto\SkippedRule;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;
use Domain\Plugins\Support\ChangedFileReader;
use Domain\Plugins\Support\FindingReader;
use Domain\Plugins\Support\ResultRecipients;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plugin_checks_read')]
#[Description('plugins.mcp.tools.read_check.description')]
final class ReadPluginCheckTool extends JournalTool
{
    /**
     * How many findings a page holds when the agent names no size.
     */
    private const int PAGE_SIZE = 50;

    /**
     * The most findings a page may hold.
     */
    private const int PAGE_SIZE_LIMIT = 200;

    /**
     * How many of the files left out for one reason are named.
     */
    private const int NAMED_FILES = 20;

    public function __construct(
        private readonly CurrentActor $current,
        private readonly ResultRecipients $recipients,
        private readonly FindingReader $findings,
        private readonly ChangedFileReader $changedFiles,
    ) {}

    /**
     * One check run of a plugin for an actor who may read it now: its state, which checkout it checked, baseline,
     * snapshot, how far it came, and its findings, counted and a page at a time. A run the actor may not read is
     * answered as one that is not there.
     */
    public function handle(Request $request): Response
    {
        $actorId = $this->current->actor()->actorId();
        $runId = $request->string('run')->toString();

        $found = Plugin::query()->whereKey($request->string('plugin')->toString())->option()
            ->flatMap(static fn (Plugin $plugin): Option => $plugin->checkRuns()->whereKey($runId)->option())
            ->filter(fn (PluginCheckRun $run): bool => $this->recipients->mayRead($actorId, $run));

        foreach ($found as $run) {
            return Response::json([
                'state' => $run->state->value,
                'reason' => $run->reason,
                'project' => $run->project_id,
                'checkout' => $run->checkout_id->getOrElse(null),
                'checkoutLabel' => $run->checkout_scope->labelFor($run->checkout_id),
                'baseline' => $run->head,
                'snapshot' => $run->snapshot_digest,
                'coverage' => self::coverageOf($run),
                'findings' => $this->findingsOf($run, $request, $actorId),
            ]);
        }

        return Response::error(__('plugins.mcp.tools.read_check.missing'));
    }

    /**
     * How far the check came: how many files it read, and which files and rules it left out and why.
     *
     * @param  PluginCheckRun  $run
     * @return array<string, mixed>
     */
    private static function coverageOf(PluginCheckRun $run): array
    {
        $coverage = CheckCoverage::fromStored($run->coverage);
        $missedFiles = [];

        foreach ($coverage->missedFiles() as $reason => $files) {
            $missedFiles[] = [
                'reason' => $reason,
                'count' => $files->count(),
                'first' => $files->take(self::NAMED_FILES)->values()->all(),
            ];
        }

        return [
            'isComplete' => $coverage->isComplete,
            'reason' => $coverage->reason->getOrElse(null),
            'filesChecked' => $coverage->checkedFiles,
            'filesNotChecked' => $missedFiles,
            'rulesChecked' => $coverage->checkedRules->all(),
            'rulesNotChecked' => self::rulesOf($coverage->missedRules()),
            'rulesNotForThisProject' => self::rulesOf($coverage->leftOutRules()),
        ];
    }

    /**
     * Each rule with the file it did not look at and why.
     *
     * @param  Collection<int, SkippedRule>  $skipped
     * @return list<array<string, string|null>>
     */
    private static function rulesOf(Collection $skipped): array
    {
        return $skipped
            ->map(static fn (SkippedRule $rule): array => [
                'rule' => $rule->rule->getOrElse(null),
                'file' => $rule->file->getOrElse(null),
                'reason' => $rule->reason->getOrElse(null),
            ])
            ->values()
            ->all();
    }

    /**
     * How many findings there are, by rule and by folder, and one page of those the call asks for.
     *
     * @param  PluginCheckRun  $run
     * @param  Request  $request
     * @param  string  $actorId
     * @return array<string, mixed>
     */
    private function findingsOf(PluginCheckRun $run, Request $request, string $actorId): array
    {
        $filter = $this->filterOf($run, $request, $actorId);
        $page = max(1, $request->integer('page', 1));
        $size = min(max(1, $request->integer('page_size', self::PAGE_SIZE)), self::PAGE_SIZE_LIMIT);

        $found = $this->findings->pageOf($run, $filter, $page, $size);

        $more = __('plugins.mcp.tools.read_check.more', [
            'page' => $page + 1,
            'pages' => $found->lastPage(),
        ]);

        return [
            'total' => $run->findings_count,
            'listed' => $found->total(),
            'byRule' => self::countsOf('rule', $this->findings->countsByRule($run, $filter)),
            'byFolder' => self::countsOf('folder', $this->findings->countsByFolder($run, $filter)),
            'page' => $found->currentPage(),
            'pageSize' => $found->perPage(),
            'items' => $found->getCollection()->map(self::itemOf(...))->all(),
            'more' => $found->hasMorePages() ? $more : null,
        ];
    }

    /**
     * The findings the call asks for.
     */
    private function filterOf(PluginCheckRun $run, Request $request, string $actorId): FindingFilter
    {
        $rule = Option::fromValue($request->string('rule')->toString());
        $paths = array_filter($request->array('paths'), is_string(...));
        $places = array_values(array_map(self::placeOf(...), $paths));

        return new FindingFilter($rule, places: Option::fromValue($places))
            ->withFiles($this->changedFilesFor($run, $request, $actorId));
    }

    /**
     * The files the call narrows the findings to by who changed them and when; none when it does not.
     *
     * @param  PluginCheckRun  $run
     * @param  Request  $request
     * @param  string  $actorId
     * @return Option<list<string>>
     */
    private function changedFilesFor(PluginCheckRun $run, Request $request, string $actorId): Option
    {
        $lists = [];

        if ($request->boolean('mine')) {
            $lists[] = $this->changedFiles->changedBy($actorId);
        }

        if ($request->boolean('changed')) {
            $lists[] = $this->changedFiles->changedSince($run);
        }

        if ($lists === []) {
            return new None();
        }

        return new Some(array_values(array_intersect(...$lists)));
    }

    /**
     * The file or folder as findings name it, without a leading ./ or a slash at its end.
     */
    private static function placeOf(string $path): string
    {
        return rtrim(Str::chopStart($path, './'), '/');
    }

    /**
     * The counts, each with what it is of.
     *
     * @param  string  $name
     * @param  array<array-key, int>  $counts
     * @return list<array<string, int|string>>
     */
    private static function countsOf(string $name, array $counts): array
    {
        $lines = [];

        foreach ($counts as $value => $count) {
            $lines[] = [
                $name => (string) $value,
                'count' => $count,
            ];
        }

        return $lines;
    }

    /**
     * One finding.
     *
     * @param  PluginFinding  $finding
     * @return array<string, int|string>
     */
    private static function itemOf(PluginFinding $finding): array
    {
        return [
            'path' => $finding->path,
            'line' => $finding->line,
            'rule' => $finding->rule,
            'text' => $finding->text,
        ];
    }

    /**
     * The plugin and the run, and which of its findings to give.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plugin' => $schema->string()->description(__('plugins.mcp.tools.read_check.plugin.description'))
                ->required(),
            'run' => $schema->string()->description(__('plugins.mcp.tools.read_check.run.description'))
                ->required(),
            'mine' => $schema->boolean()->description(__('plugins.mcp.tools.read_check.mine')),
            'changed' => $schema->boolean()->description(__('plugins.mcp.tools.read_check.changed')),
            'paths' => $schema->array()->items($schema->string())
                ->description(__('plugins.mcp.tools.read_check.paths')),
            'rule' => $schema->string()->description(__('plugins.mcp.tools.read_check.rule')),
            'page' => $schema->integer()->description(__('core.mcp.index_tool.page')),
            'page_size' => $schema->integer()->description(__('plugins.mcp.tools.read_check.page_size')),
        ];
    }
}
