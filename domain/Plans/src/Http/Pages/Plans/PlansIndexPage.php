<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Plans list with nothing open beside it.
 */
#[TypeScript]
final class PlansIndexPage extends PlansPage {}
