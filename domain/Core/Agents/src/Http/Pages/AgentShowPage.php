<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Http\Layouts\AgentShowPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent beside the list, with no panel open. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/agents/{agent}', 'agents.show')]
final class AgentShowPage extends AgentShowPageLayout {}
