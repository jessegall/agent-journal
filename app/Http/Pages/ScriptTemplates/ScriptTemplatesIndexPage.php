<?php

declare(strict_types=1);

namespace App\Http\Pages\ScriptTemplates;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The saved templates or the built-in examples with none chosen: the list alone, its slot showing where to start.
 */
#[TypeScript]
final class ScriptTemplatesIndexPage extends ScriptTemplatesPage {}
