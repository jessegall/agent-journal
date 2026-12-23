<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Http\Layouts\AgentsPageLayout;
use Domain\Core\Agents\Http\Requests\AgentIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of agents alone.
 */
#[TypeScript]
#[Route('/agents', 'agents.index')]
#[PageRequest(AgentIndexRequest::class)]
final class AgentsIndexPage extends AgentsPageLayout {}
