<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Http\Layouts\AgentShowPageLayout;
use Domain\Core\Agents\Http\Requests\AgentShowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent beside the list, with no panel open. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/agents/{agent}', 'agents.show')]
#[PageRequest(AgentShowRequest::class)]
final class AgentShowPage extends AgentShowPageLayout {}
