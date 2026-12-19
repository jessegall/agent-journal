<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Attributes\DataResolver;
use App\Http\Layouts\DialogPageLayout;
use App\Http\Screens\Attributes\Route;
use Domain\Chat\ChatDomain;
use Domain\Projects\Data\AgentProjectsData;
use Domain\Projects\Http\Requests\AgentProjectsRequest;
use Domain\Projects\Http\Resolvers\AgentProjectsResolver;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The dialog that adds a project to an agent or removes one, opened from the agent's pop-up in its chat.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
#[Route('/projects/agents/{agent}', 'projects.agents')]
final class AgentProjectsPage extends DialogPageLayout
{
    #[Hidden, FromContainer(AgentProjectsRequest::class)]
    public AgentProjectsRequest $agentRequest;

    /**
     * The projects the agent holds and those it can get.
     */
    #[DataResolver(AgentProjectsResolver::class)]
    public ClosureLazy|AgentProjectsData $agentProjects;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function dialogTitle(): string
    {
        return __('projects.agent_projects.title', ['agent' => $this->agentRequest->record()->name]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function bodyPath(): string
    {
        return 'components/project/AgentProjects';
    }

    /**
     * Where Close goes when the dialog was opened on its own: the agent.
     */
    #[Override]
    protected function closeHref(): string
    {
        return route('agents.show', $this->agentRequest->recordId());
    }
}
