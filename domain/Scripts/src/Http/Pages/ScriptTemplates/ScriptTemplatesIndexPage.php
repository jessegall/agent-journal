<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages\ScriptTemplates;

use Domain\Scripts\Http\Layouts\ScriptTemplates\ScriptTemplatesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The saved templates or the built-in examples with none chosen: the list alone, its slot showing where to start.
 *
 * @deprecated
 */
#[TypeScript]
final class ScriptTemplatesIndexPage extends ScriptTemplatesPageLayout {}
