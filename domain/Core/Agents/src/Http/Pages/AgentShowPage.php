<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use Domain\Core\Agents\Http\Layouts\AgentShowPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent beside the list, with no panel open. Opening it changes nothing.
 */
#[TypeScript]
final class AgentShowPage extends AgentShowPageLayout {}
