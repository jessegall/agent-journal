<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Pages;

use Domain\Agents\Http\Layouts\AgentsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of agents alone.
 */
#[TypeScript]
final class AgentsIndexPage extends AgentsPageLayout {}
