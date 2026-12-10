<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents;

use App\Http\Layouts\Agents\AgentsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Agents page with no agent chosen: the list alone, its slot showing where to start.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentsIndexPage extends AgentsPageLayout {}
