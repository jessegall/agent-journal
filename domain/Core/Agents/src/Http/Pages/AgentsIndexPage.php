<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use Domain\Core\Agents\Http\Layouts\AgentsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of agents alone.
 */
#[TypeScript]
final class AgentsIndexPage extends AgentsPageLayout {}
