<?php

declare(strict_types=1);

namespace Domain\Delegation;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use Domain\Automation\AutomationDomain;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Delegation\Automation\AutomationChildStartStateSource;
use Domain\Delegation\Automation\BranchExample;
use Domain\Delegation\Automation\StartAgent;
use Domain\Delegation\Automation\StartAgentWaiters;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Commands\DispatchFor\DispatchForCommand;
use Domain\Delegation\Instructions\StartedAgentInstructionFilter;
use Domain\Delegation\Marks\StartedAgentMark;
use Domain\Delegation\Mcp\Tools\DispatchAgentTool;
use Domain\Delegation\Mcp\Tools\DispatchManyAgentsTool;
use Domain\Delegation\States\DelegationRootState;
use Domain\Delegation\States\StartChildState;
use Domain\Delegation\States\StoppedAgentsState;
use Domain\Delegation\Triggers\BeforeDispatch;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\ProjectsDomain;
use Domain\Toolkits\ToolkitsDomain;
use Override;

/**
 * Agents start child agents of their own on a profile, each with one job, in their project folder or a copy of it.
 */
#[Registers(
    commands: [DispatchAgentCommand::class, DispatchForCommand::class],
    tools: [DispatchAgentTool::class, DispatchManyAgentsTool::class],
    states: [DelegationRootState::class, StartChildState::class, StoppedAgentsState::class],
    extensions: [
        StartedAgentInstructionFilter::class,
        StartedAgentMark::class,
        StartAgent::class,
        BranchExample::class,
        StartAgentWaiters::class,
        BeforeDispatch::class,
        AutomationChildStartStateSource::class,
    ],
)]
final readonly class DelegationDomain implements Domain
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
                AgentsDomain::class,
                InboxesDomain::class,
                ProfilesDomain::class,
                ProjectsDomain::class,
                ToolkitsDomain::class,
            ],
            optional: [ChatDomain::class, AutomationDomain::class],
        );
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
    public function settings(): array
    {
        return [
            new SettingDeclaration(
                StoppedAgentsState::TOOL_USES_BEFORE_REMINDING,
                __('delegation.settings.stopped_reminder.label'),
                __('delegation.settings.stopped_reminder.description'),
                SettingGroup::Domain,
                SettingType::Number,
                200,
                isForUsers: true,
                unit: new Some(__('delegation.settings.stopped_reminder.unit')),
            ),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of();
    }
}
