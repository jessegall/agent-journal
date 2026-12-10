<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Agents\Resources\AgentResource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script editor as it is sent out: its agent's fields, given by the editor's own asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ScriptEditorResource extends AgentResource {}
