<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use Domain\Plans\Http\Layouts\PlansPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of plans alone.
 */
#[TypeScript]
final class PlansIndexPage extends PlansPageLayout {}
