<?php

declare(strict_types=1);

namespace Domain\Metrics\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class MetricIndexRequest extends MetricRequest {}
