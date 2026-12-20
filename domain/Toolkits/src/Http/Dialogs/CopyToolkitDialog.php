<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use Domain\Toolkits\Attributes\EditorMode;
use Domain\Toolkits\Enums\ToolkitEditorMode;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The editor of a copy of a toolkit.
 */
#[TypeScript]
#[EditorMode(ToolkitEditorMode::Copy)]
#[DialogComponent('components/dialog/ToolkitDialog')]
final class CopyToolkitDialog extends ToolkitDialog {}
