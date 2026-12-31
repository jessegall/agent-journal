<?php

declare(strict_types=1);

namespace Domain\Metrics\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Numbers to save under one metric, named by its name or by its reference.
 */
final class MetricBatch extends JournalDto
{
    /**
     * @param  string  $metric  a name, or a reference metric:…
     * @param  list<PointDraft>  $points
     * @param  Option<string>  $project  a project, or "none"; none for the project the writer works in
     * @param  Option<string>  $unit
     * @param  bool  $isNew  whether a name close to another one is meant as a metric of its own
     */
    public function __construct(
        public readonly string $metric,
        public readonly array $points,
        public readonly Option $project = new None(),
        public readonly Option $unit = new None(),
        public readonly bool $isNew = false,
    ) {}
}
