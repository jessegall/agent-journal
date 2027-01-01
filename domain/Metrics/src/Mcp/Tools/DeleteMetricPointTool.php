<?php

declare(strict_types=1);

namespace Domain\Metrics\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use App\Mcp\Contracts\Confirmable;
use Domain\Metrics\Commands\DeleteMetricPoint\DeleteMetricPointCommand;
use Domain\Metrics\Mcp\MetricArguments;
use Domain\Metrics\Mcp\MetricBatchReader;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Support\MetricFinder;
use Domain\Metrics\Support\MetricMoment;
use Domain\Metrics\Support\MetricNumber;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Deletes one number of a metric, once the caller confirmed it.
 */
#[Name('metrics_delete')]
#[Policy(Metric::class, Authorize::Delete)]
#[UseWords('metrics.mcp.tools.delete.done')]
#[Description('metrics.mcp.tools.delete.description')]
final class DeleteMetricPointTool extends CommandTool implements Confirmable
{
    protected string $command = DeleteMetricPointCommand::class;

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
            'metric' => $schema->string()->description(__('metrics.mcp.tools.delete.metric.description'))->required(),
            'point' => $schema->string()->description(__('metrics.mcp.tools.delete.point.description'))->required(),
            'version' => $schema->integer()->description(__('metrics.mcp.tools.delete.version.description'))->required(),
            'project' => $schema->string()->description(__('metrics.mcp.tools.delete.project.description')),
        ];
    }

    /**
     * Which number goes; none for a call that will be refused.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    #[Override]
    public function questionFor(Request $request): Option
    {
        try {
            $arguments = MetricArguments::of($request);
            $metric = $this->metricOf($arguments);
            $point = $metric->getPoint($this->batches->pointIdOf($arguments, 'point', $metric));

            if (! $this->allows($metric) || $point->version !== $this->batches->versionOf($arguments)) {
                return new None();
            }
        } catch (DomainRefusal) {
            return new None();
        }

        return new Some(__('metrics.mcp.tools.delete.question', [
            'value' => (string) MetricNumber::sent($point->value),
            'name' => $metric->name,
            'at' => MetricMoment::sent($point->at->toImmutable(), $point->offset_minutes),
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $arguments = MetricArguments::of($request);
        $metric = $this->metricOf($arguments);

        return new DeleteMetricPointCommand(
            $metric->id,
            $this->batches->pointIdOf($arguments, 'point', $metric),
            $this->batches->versionOf($arguments),
        );
    }

    /**
     * Keeps the metric reference intact for the lookup after confirmation.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function argumentsForKeptCall(Request $request): array
    {
        return $request->all();
    }

    /**
     * @param  MetricArguments  $arguments
     * @return Metric
     */
    private function metricOf(MetricArguments $arguments): Metric
    {
        return $this->metrics->existing(
            $arguments->words('metric')->getOrElse(''),
            $this->current->actor(),
            $arguments->words('project'),
        );
    }
}
