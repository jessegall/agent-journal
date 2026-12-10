<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use Domain\Scripts\Http\Layouts\ScriptsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of scripts alone.
 */
#[TypeScript]
final class ScriptsIndexPage extends ScriptsPageLayout {}
