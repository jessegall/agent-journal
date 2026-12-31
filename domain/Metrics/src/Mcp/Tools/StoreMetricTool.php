<?php

declare(strict_types=1);

namespace Domain\Metrics\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Records\RecordReference;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Metrics\Commands\CorrectMetricPoint\CorrectMetricPointCommand;
use Domain\Metrics\Commands\StoreMetricPoints\StoreMetricPointsCommand;
use Domain\Metrics\Dto\StoredMetric;
use Domain\Metrics\Dto\StoredPoint;
use Domain\Metrics\Mcp\MetricArguments;
use Domain\Metrics\Mcp\MetricBatchReader;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Resources\MetricPointResource;
use Domain\Metrics\Support\MetricFinder;
use Domain\Metrics\Support\MetricMoment;
use Domain\Metrics\Support\MetricNumber;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Saves numbers under a metric, or corrects one.
 */
#[Name('metrics_store')]
#[UseWords('metrics.mcp.tools.store.done')]
#[Policy(Metric::class, Authorize::Update)]
#[Description('metrics.mcp.tools.store.description')]
final class StoreMetricTool extends CommandTool
{
    protected string $command = StoreMetricPointsCommand::class;

    public function __construct(
        private readonly MetricBatchReader $batches,
        private readonly MetricFinder $metrics,
        private readonly CurrentActor $current,
    ) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'metric' => $schema->string()->description(__('metrics.mcp.tools.store.metric.description'))->required(),
            'value' => $schema->number()->description(__('metrics.mcp.tools.store.value.description')),
            'at' => $schema->string()->description(__('metrics.mcp.tools.store.at.description')),
            'labels' => $schema->object()->description(__('metrics.mcp.tools.store.labels.description')),
            'points' => $schema->array()
                ->items($schema->object([
                    'value' => $schema->number()->required(),
                    'at' => $schema->string(),
                    'labels' => $schema->object(),
                ]))
                ->description(__('metrics.mcp.tools.store.points.description')),
            'unit' => $schema->string()->description(__('metrics.mcp.tools.store.unit.description')),
            'project' => $schema->string()->description(__('metrics.mcp.tools.store.project.description')),
            'isNew' => $schema->boolean()->description(__('metrics.mcp.tools.store.is_new.description')),
            'replace' => $schema->string()->description(__('metrics.mcp.tools.store.replace.description')),
            'version' => $schema->integer()->description(__('metrics.mcp.tools.store.version.description')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $arguments = MetricArguments::of($request);

        if (! $arguments->has('replace')) {
            return new StoreMetricPointsCommand($this->batches->read($arguments));
        }

        $metric = $this->metrics->existing(
            $arguments->words('metric')->getOrElse(''),
            $this->current->actor(),
            $arguments->words('project'),
        );

        return new CorrectMetricPointCommand($metric->id, $this->batches->correction($arguments, $metric));
    }

    /**
     * A correction needs the right to change the metric; saving checks that itself, as the metric may not be there yet.
     */
    #[Override]
    protected function policiesFor(Command $command): iterable
    {
        if ($command instanceof CorrectMetricPointCommand) {
            return parent::policiesFor($command);
        }

        return [];
    }

    /**
     * The reference of the metric and each point with its version.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        return match (true) {
            $result instanceof StoredMetric => self::storedOf($result),
            $result instanceof MetricPointResource => self::correctedOf($result),
            default => parent::outputOf($result),
        };
    }

    /**
     * @param  StoredMetric  $stored
     * @return array<string, mixed>
     */
    private static function storedOf(StoredMetric $stored): array
    {
        $saved = count(array_filter($stored->points, static fn (StoredPoint $point): bool => $point->wasSaved));

        $output = [
            'metric' => new RecordReference('metric', $stored->metricId)->toText(),
            'name' => $stored->name,
            'saved' => $saved,
            'alreadySaved' => count($stored->points) - $saved,
            'points' => array_map(self::pointOf(...), $stored->points),
        ];

        foreach ($stored->unit as $unit) {
            $output['unit'] = $unit;
        }

        return $output;
    }

    /**
     * @param  MetricPointResource  $point
     * @return array<string, mixed>
     */
    private static function correctedOf(MetricPointResource $point): array
    {
        return [
            'metric' => new RecordReference('metric', $point->metricId)->toText(),
            'point' => $point->id,
            'value' => MetricNumber::sent($point->value),
            'at' => MetricMoment::sent($point->at->toImmutable(), $point->offsetMinutes),
            'version' => $point->version,
        ];
    }

    /**
     * One point as the agent reads it.
     *
     * @param  StoredPoint  $point
     * @return array<string, mixed>
     */
    private static function pointOf(StoredPoint $point): array
    {
        $fields = [
            'point' => $point->pointId,
            'value' => MetricNumber::sent($point->value),
            'at' => $point->at,
            'version' => $point->version,
        ];

        if (! $point->wasSaved) {
            $fields['note'] = self::alreadySavedPrompt();
        }

        return $fields;
    }

    /**
     * The note that the numbers stood there already.
     */
    private static function alreadySavedPrompt(): string
    {
        return __('metrics.prompts.already_saved');
    }
}
