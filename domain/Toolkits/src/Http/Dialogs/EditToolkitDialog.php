<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use Domain\Toolkits\Attributes\EditorMode;
use Domain\Toolkits\Enums\ToolkitEditorMode;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The editor of a toolkit made here.
 */
#[TypeScript]
#[EditorMode(ToolkitEditorMode::Edit)]
#[DialogComponent('components/dialog/ToolkitDialog')]
final class EditToolkitDialog extends ToolkitDialog {}
