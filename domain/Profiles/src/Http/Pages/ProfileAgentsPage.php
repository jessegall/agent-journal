<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\Scoped;
use App\Http\Scopes\RecordValue;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Http\Layouts\AgentsPageLayout;
use Domain\Core\Agents\Models\Agent;
use Domain\Profiles\Http\Requests\ProfileAgentsRequest;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agents that work by the profile the route names, in the agents list.
 */
#[TypeScript]
#[Route('/profiles/{profile}/agents', 'profiles.agents')]
#[Scoped(Agent::class, 'forActorIds', new RecordValue(ProfileRequest::class, 'agentActorIds'))]
#[PageRequest(ProfileAgentsRequest::class)]
final class ProfileAgentsPage extends AgentsPageLayout
{
    #[Hidden, FromContainer(ProfileRequest::class)]
    public ProfileRequest $request;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        $profile = $this->request->record();

        return [
            BreadcrumbData::to(__('profiles.title'), route('profiles.index')),
            BreadcrumbData::to($profile->name, route('profiles.show', $profile->id)),
        ];
    }
}
