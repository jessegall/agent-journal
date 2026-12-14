<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Http\Layouts\AgentsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of agents alone.
 */
#[TypeScript]
#[Route('/agents', 'agents.index')]
final class AgentsIndexPage extends AgentsPageLayout {}
