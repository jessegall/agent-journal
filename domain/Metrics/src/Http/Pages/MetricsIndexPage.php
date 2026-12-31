<?php

declare(strict_types=1);

namespace Domain\Metrics\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Metrics\Http\Layouts\MetricsPageLayout;
use Domain\Metrics\Http\Requests\MetricIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of metrics alone.
 */
#[TypeScript]
#[Route('/metrics', 'metrics.index')]
#[PageRequest(MetricIndexRequest::class)]
final class MetricsIndexPage extends MetricsPageLayout {}
