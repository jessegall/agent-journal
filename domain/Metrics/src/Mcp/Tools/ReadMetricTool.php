<?php

declare(strict_types=1);

namespace Domain\Metrics\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Mcp\Attributes\UseWords;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\JournalTool;
use Domain\Metrics\Dto\MetricSelection;
use Domain\Metrics\Dto\MetricSummary;
use Domain\Metrics\Enums\ReadShow;
use Domain\Metrics\Exceptions\MetricRefused;
use Domain\Metrics\Mcp\MetricArguments;
use Domain\Metrics\Mcp\MetricChartText;
use Domain\Metrics\Mcp\MetricCursor;
use Domain\Metrics\Mcp\MetricSelectionReader;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Models\MetricPoint;
use Domain\Metrics\Support\MetricFinder;
use Domain\Metrics\Support\MetricMoment;
use Domain\Metrics\Support\MetricNumber;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Reads the numbers of a metric, or what they come to.
 */
#[WholeOutput]
#[Name('metrics_read')]
#[ToolUse(ToolType::Read)]
#[Policy(Metric::class, Authorize::Read)]
#[UseWords('metrics.mcp.tools.read.done')]
#[Description('metrics.mcp.tools.read.description')]
final class ReadMetricTool extends JournalTool
{
    private const int PAGE_SIZE = 20;

    private const int PAGE_SIZE_LIMIT = 100;

    /**
     * The most bytes the rows of one page take, so the answer stays one an agent gets whole.
     */
    private const int BYTES_LIMIT = 32_768;

    public function __construct(
        private readonly MetricFinder $metrics,
        private readonly MetricSelectionReader $selections,
        private readonly CurrentActor $current,
        private readonly ActorNameReader $names,
    ) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'metric' => $schema->string()->description(__('metrics.mcp.tools.read.metric.description'))->required(),
            'show' => $schema->string()
                ->enum(array_column(ReadShow::cases(), 'value'))
                ->description(__('metrics.mcp.tools.read.show.description')),
            'labels' => $schema->object()->description(__('metrics.mcp.tools.read.labels.description')),
            'from' => $schema->string()->description(__('metrics.mcp.tools.read.from.description')),
            'until' => $schema->string()->description(__('metrics.mcp.tools.read.until.description')),
            'x' => $schema->string()->description(__('metrics.mcp.tools.read.x.description')),
            'split' => $schema->string()->description(__('metrics.mcp.tools.read.split.description')),
            'limit' => $schema->integer()->description(__('metrics.mcp.tools.read.limit.description')),
            'cursor' => $schema->string()->description(__('metrics.mcp.tools.read.cursor.description')),
            'project' => $schema->string()->description(__('metrics.mcp.tools.read.project.description')),
        ];
    }

    /**
     * The numbers asked for, or what they come to.
     */
    public function handle(Request $request): Response
    {
        $arguments = MetricArguments::of($request);

        $metric = $this->metrics->existing(
            $arguments->words('metric')->getOrElse(''),
            $this->current->actor(),
            $arguments->words('project'),
        );

        if (! $this->allows($metric)) {
            throw MetricRefused::because('unknown_reference', [
                'reference' => $arguments->words('metric')->getOrElse(''),
            ]);
        }

        $selection = $this->selections->read($arguments);
        $show = $this->showOf($arguments);
        $summary = $metric->summaryOf($selection);

        $answer = [
            'metric' => new RecordReference('metric', $metric->id)->toText(),
            'name' => $metric->name,
            'count' => $summary->count,
        ];

        foreach ($metric->unit as $unit) {
            $answer['unit'] = $unit;
        }

        return self::textResponseOf([
            ...$answer,
            ...match ($show) {
                ReadShow::Points => $this->pageOf($arguments, $metric, $selection, $summary),
                ReadShow::Last => $this->lastOf($metric, $selection),
                ReadShow::Sum, ReadShow::Mean => $this->totalsOf($metric, $selection, $summary),
            },
        ]);
    }

    /**
     * @param  MetricArguments  $arguments
     * @return ReadShow
     */
    private function showOf(MetricArguments $arguments): ReadShow
    {
        $words = $arguments->words('show')->getOrElse(ReadShow::Points->value);

        return ReadShow::tryFrom($words) ?? throw MetricRefused::because('bad_show');
    }

    /**
     * The sum and the mean; refused where numbers of the period were pruned.
     *
     * @param  Metric  $metric
     * @param  MetricSelection  $selection
     * @param  MetricSummary  $summary
     * @return array<string, mixed>
     */
    private function totalsOf(Metric $metric, MetricSelection $selection, MetricSummary $summary): array
    {
        foreach ($this->missingFrom($metric, $selection) as $from) {
            throw MetricRefused::because('partial', ['from' => $from]);
        }

        $totals = [];

        foreach ($summary->sum as $sum) {
            $totals['sum'] = MetricNumber::sent($sum);
        }

        foreach ($summary->mean as $mean) {
            $totals['mean'] = MetricNumber::sent($mean);
        }

        return $totals;
    }

    /**
     * The number of the latest moment, and whether another one has that moment too.
     *
     * @param  Metric  $metric
     * @param  MetricSelection  $selection
     * @return array<string, mixed>
     */
    private function lastOf(Metric $metric, MetricSelection $selection): array
    {
        $latest = $metric->latestOf($selection, 2);

        if ($latest->isEmpty()) {
            return [];
        }

        $first = $latest->first();
        $last = ['last' => $this->rowOf($first, $this->names->namesOf([$first->actor_id]))];

        if ($latest->count() > 1 && $latest->last()->at->equalTo($first->at)) {
            $last['tied'] = true;
        }

        return $last;
    }

    /**
     * A page of the numbers, newest first, with the chart block of the whole selection.
     *
     * @param  MetricArguments  $arguments
     * @param  Metric  $metric
     * @param  MetricSelection  $selection
     * @param  MetricSummary  $summary
     * @return array<string, mixed>
     */
    private function pageOf(
        MetricArguments $arguments,
        Metric $metric,
        MetricSelection $selection,
        MetricSummary $summary,
    ): array {
        $size = (int) min(self::PAGE_SIZE_LIMIT, max(1, (int) $arguments->words('limit')->getOrElse((string) self::PAGE_SIZE)));
        $query = $this->queryOf($metric, $selection);
        $after = MetricCursor::read($query, $summary->mark, $arguments->words('cursor'));

        $points = $metric->latestOf($selection, $size + 1, $after);
        $shown = $this->fitting($points->take($size));

        $page = [
            'points' => $shown['rows'],
            'more' => $points->count() > count($shown['rows']),
        ];

        if ($page['more']) {
            $last = $points[count($shown['rows']) - 1];
            $at = $last->at->utc()->format(MetricMoment::STORED);

            $page['next'] = MetricCursor::written($query, $summary->mark, $at, $last->id);
        }

        foreach ($this->missingFrom($metric, $selection) as $from) {
            $page['partialHistory'] = $this->partialHistoryPrompt($from);
        }

        $x = $this->labelAsked($arguments, 'x', $metric, $selection);
        $split = $this->labelAsked($arguments, 'split', $metric, $selection);

        if ($summary->count > 0) {
            $page['chart'] = MetricChartText::of($metric, $selection, $x, $split);
        }

        return $page;
    }

    /**
     * The label the chart is asked to go by; refused for one no number of the selection has.
     *
     * @param  MetricArguments  $arguments
     * @param  string  $argument
     * @param  Metric  $metric
     * @param  MetricSelection  $selection
     * @return Option<string>
     */
    private function labelAsked(
        MetricArguments $arguments,
        string $argument,
        Metric $metric,
        MetricSelection $selection,
    ): Option {
        $label = $arguments->words($argument)->map(mb_strtolower(...));

        foreach ($label as $name) {
            if (! $metric->hasLabel($selection, $name)) {
                throw MetricRefused::because('unknown_label', [
                    'label' => $name,
                    'field' => $argument,
                ]);
            }
        }

        return $label;
    }

    /**
     * The first moment that is complete, when the period asked for starts before it.
     *
     * @param  Metric  $metric
     * @param  MetricSelection  $selection
     * @return Option<string>
     */
    private function missingFrom(Metric $metric, MetricSelection $selection): Option
    {
        $complete = $metric->completeFrom();

        foreach ($complete as $from) {
            if ($selection->from->filter(static fn ($asked): bool => $asked >= $from)->isDefined()) {
                return new None();
            }
        }

        return $complete->map(static fn ($from): string => MetricMoment::sent($from, 0));
    }

    /**
     * What the question was, so a cursor serves only the one that gave it.
     */
    private function queryOf(Metric $metric, MetricSelection $selection): string
    {
        return hash('xxh128', implode("\n", [
            $this->current->actor()->actorId(),
            $metric->id,
            $selection->labels->key(),
            ...$selection->from->map(static fn ($from): string => $from->toIso8601String()),
            '',
            ...$selection->until->map(static fn ($until): string => $until->toIso8601String()),
        ]));
    }

    /**
     * The rows of the points that fit in one answer, whole rows only.
     *
     * @param  Collection<int, MetricPoint>  $points
     * @return array{rows: list<array<string, mixed>>}
     */
    private function fitting(Collection $points): array
    {
        $names = $this->names->namesOf($points->pluck('actor_id')->unique()->values()->all());
        $rows = [];
        $bytes = 0;

        foreach ($points as $point) {
            $row = $this->rowOf($point, $names);
            $bytes += strlen((string) json_encode($row));

            if ($bytes > self::BYTES_LIMIT) {
                break;
            }

            $rows[] = $row;
        }

        return ['rows' => $rows];
    }

    /**
     * @param  MetricPoint  $point
     * @param  array<string, string>  $names
     * @return array<string, mixed>
     */
    private function rowOf(MetricPoint $point, array $names): array
    {
        $row = [
            'point' => $point->id,
            'value' => MetricNumber::sent($point->value),
            'at' => MetricMoment::sent($point->at->toImmutable(), $point->offset_minutes),
            'version' => $point->version,
            'by' => $names[$point->actor_id] ?? $point->actor_id,
        ];

        $labels = (array) $point->labels;

        if ($labels !== []) {
            $row['labels'] = $labels;
        }

        if ($point->is_entry_time) {
            $row['atIsEntryTime'] = true;
        }

        if ($point->version > 1) {
            $row['corrected'] = true;
        }

        if ($point->is_fed) {
            $row['automatic'] = true;
        }

        return $row;
    }

    /**
     * The note that numbers before the moment were deleted.
     */
    private function partialHistoryPrompt(string $from): string
    {
        return __('metrics.prompts.partial_history', ['from' => $from]);
    }
}
