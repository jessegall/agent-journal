<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use Domain\Plans\Http\Layouts\Plans\PlansPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Plans list with nothing open beside it.
 *
 * @deprecated
 */
#[TypeScript]
final class PlansIndexPage extends PlansPageLayout {}
