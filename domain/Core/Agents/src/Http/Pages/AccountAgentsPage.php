<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Http\Attributes\Scoped;
use App\Http\Scopes\RouteValue;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Http\Layouts\AgentsPageLayout;
use Domain\Core\Agents\Models\Agent;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agents on one account, whose id the route names.
 */
#[TypeScript]
#[Route('/agents/accounts/{account}', 'agents.account')]
#[Scoped(Agent::class, 'onAccount', new RouteValue('account'))]
final class AccountAgentsPage extends AgentsPageLayout {}
