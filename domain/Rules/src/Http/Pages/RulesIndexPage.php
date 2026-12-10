<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages;

use Domain\Rules\Http\Layouts\RulesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of rules alone.
 */
#[TypeScript]
final class RulesIndexPage extends RulesPageLayout {}
