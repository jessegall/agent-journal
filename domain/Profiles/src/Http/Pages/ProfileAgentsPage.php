<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Http\Attributes\Scoped;
use App\Http\Scopes\RecordValue;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Http\Layouts\AgentsPageLayout;
use Domain\Core\Agents\Models\Agent;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agents that work by the profile the route names, in the agents list.
 */
#[TypeScript]
#[Route('/profiles/{profile}/agents', 'profiles.agents')]
#[Scoped(Agent::class, 'forActorIds', new RecordValue(ProfileRequest::class, 'agentActorIds'))]
final class ProfileAgentsPage extends AgentsPageLayout {}
