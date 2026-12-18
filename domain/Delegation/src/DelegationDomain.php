<?php

declare(strict_types=1);

namespace Domain\Delegation;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Instructions\Contracts\InstructionSourceProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Enums\Icon;
use App\Http\Actions\ActionDefinition;
use App\Http\Actions\Contracts\ActionMarkProvider;
use App\Http\Actions\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Instructions\DelegationInstructionSource;
use Domain\Delegation\Mcp\Tools\DispatchAgentTool;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * Agents start subagents of their own on a profile, each with one job, in their project folder or a copy of it.
 */
final readonly class DelegationDomain implements ActionMarkProvider, Domain, InstructionSourceProvider
{
    #[Override]
    public function title(): string
    {
        return __('delegation.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('delegation.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                ActorsDomain::class,
                AgentsDomain::class,
                InboxesDomain::class,
                ProfilesDomain::class,
                ProjectsDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return DelegationApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            DispatchAgentCommand::class,
        ];
    }

    #[Override]
    public function actionMarks(): array
    {
        $line = new MarkPreview(__('delegation.mark.request'), Icon::Agents);

        return [
            new ActionDefinition('dispatch', MarkStep::Request, $line, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            DispatchAgentTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of();
    }

    #[Override]
    public function instructionSources(): array
    {
        return [
            DelegationInstructionSource::class,
        ];
    }
}
