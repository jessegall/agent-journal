<?php

declare(strict_types=1);

namespace Domain\Metrics\Http\Pages;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Concerns\SelectsRecord;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Metrics\Data\MetricData;
use Domain\Metrics\Data\MetricNumbersData;
use Domain\Metrics\Events\MetricEvent;
use Domain\Metrics\Events\MetricMoveEvent;
use Domain\Metrics\Http\Layouts\MetricsPageLayout;
use Domain\Metrics\Http\Requests\MetricRequest;
use Domain\Metrics\Http\Requests\MetricShowRequest;
use Domain\Metrics\Http\Resolvers\MetricPageBuilder;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One metric beside the list: its chart and its numbers, which a user corrects in place.
 */
#[TypeScript]
#[PageRequest(MetricShowRequest::class)]
#[Route('/metrics/{metric}', 'metrics.show')]
final class MetricShowPage extends MetricsPageLayout
{
    use SelectsRecord;

    #[Hidden, FromContainer(MetricRequest::class)]
    public MetricRequest $request;

    #[Hidden, FromContainer(MetricPageBuilder::class)]
    public MetricPageBuilder $reading;

    #[Computed]
    public ClosureLazy|MetricData $metric {
        get => Lazy::closure(fn (): MetricData => $this->reading->metric($this->request->record()));
    }

    /**
     * The metric's project, unit and owner.
     */
    #[Computed]
    public LiveProp|string $line {
        get => DataResolver::liveReadWithLateEvents(
            fn (): string => $this->reading->lineOf($this->request->record()),
            $this->moveEvents(...),
        );
    }

    /**
     * What stands in the chart block; none while the metric has no number.
     *
     * @var LiveProp|Option<string>
     */
    #[Computed]
    public LiveProp|Option $chart {
        get => DataResolver::liveReadWithLateEvents(
            fn (): Option => $this->reading->chartOf($this->request->record()),
            $this->events(...),
        );
    }

    #[Computed]
    public LiveProp|MetricNumbersData $numbers {
        get => DataResolver::liveReadWithLateEvents(
            fn (): MetricNumbersData => $this->reading->numbers(
                $this->request->record(),
                $this->request->numbersPage(),
            ),
            $this->events(...),
        );
    }

    /**
     * The metric's own name, for the browser's tab.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->request->record()->name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/MetricRecord');
    }

    /**
     * The broadcasts after which the chart or the numbers read differently.
     *
     * @return list<string>
     */
    private function events(): array
    {
        $place = RecordReference::of($this->request->record());

        return DataResolver::broadcastNamesAt([MetricEvent::class], [$place]);
    }

    /**
     * The broadcasts after which the metric belongs to another project.
     *
     * @return list<string>
     */
    private function moveEvents(): array
    {
        $place = RecordReference::of($this->request->record());

        return DataResolver::broadcastNamesAt([MetricMoveEvent::class], [$place]);
    }
}
