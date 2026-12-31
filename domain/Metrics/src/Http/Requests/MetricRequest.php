<?php

declare(strict_types=1);

namespace Domain\Metrics\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Metrics\Models\Metric;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one metric.
 */
#[Scoped]
class MetricRequest extends RecordRequest
{
    /**
     * The metric the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Metric
    {
        return once(fn (): Metric => Metric::query()->findOrFail($this->recordId()));
    }

    /**
     * The page of numbers the address names, the first when it names none.
     */
    public function numbersPage(): int
    {
        return $this->integer('numbers', 1);
    }

    /**
     * The route value that holds the metric's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'metric';
    }
}
