<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plans\Http\Layouts\PlansPageLayout;
use Domain\Plans\Http\Requests\PlanIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of plans alone.
 */
#[TypeScript]
#[Route('/plans', 'plans.index')]
#[PageRequest(PlanIndexRequest::class)]
final class PlansIndexPage extends PlansPageLayout {}
