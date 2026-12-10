<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules;

use Domain\Rules\Http\Layouts\Rules\RulesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Rules page with no rule chosen: the list alone, its slot showing where to start.
 *
 * @deprecated
 */
#[TypeScript]
final class RulesIndexPage extends RulesPageLayout {}
