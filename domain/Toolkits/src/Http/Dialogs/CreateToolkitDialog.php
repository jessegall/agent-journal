<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use Domain\Toolkits\Attributes\EditorMode;
use Domain\Toolkits\Enums\ToolkitEditorMode;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The editor of a new toolkit.
 */
#[TypeScript]
#[EditorMode(ToolkitEditorMode::Create)]
#[DialogComponent('components/dialog/ToolkitDialog')]
final class CreateToolkitDialog extends ToolkitDialog {}
