<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Domains\Concerns\HasLinkRecords;
use App\Domains\Concerns\HasStates;
use App\Domains\Domain;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Mcp\Contracts\McpToolProvider;
use App\Records\Contracts\BaseStateProvider;
use App\Records\Contracts\LinkRecordProvider;
use App\Records\Contracts\StateProvider;
use App\Skills\Contracts\SkillProvider;
use App\States\AgentState;
use App\Support\NamespaceExports;
use App\Support\SearchSource;
use Domain\Rules\Commands\ApproveRule\ApproveRuleCommand;
use Domain\Rules\Commands\DenyRule\DenyRuleCommand;
use Domain\Rules\Contracts\RuleRepository;
use Domain\Rules\Data\RuleList;
use Domain\Rules\Data\RuleView;
use Domain\Rules\Dtos\RuleDetails;
use Domain\Rules\Dtos\RuleFilters;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Events\RuleApproved;
use Domain\Rules\Events\RuleRefused;
use Domain\Rules\Events\RuleRemoved;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Exceptions\RuleNotProposed;
use Domain\Rules\Mcp\Resources\RulesResource;
use Domain\Rules\Mcp\Tools\ProposeRuleTool;
use Domain\Rules\Mcp\Tools\RuleReadTool;
use Domain\Rules\Mcp\Tools\RulesListTool;
use Domain\Rules\Models\Rule;
use Domain\Rules\Policies\RulePolicy;
use Domain\Rules\Support\Mcp\ActiveRulesOverview;
use Domain\Rules\Support\RuleRecordProvider;
use Domain\Rules\Support\RuleReferenceRecognizer;
use Domain\Rules\Support\RuleSearchAccess;
use Domain\Rules\Support\RuleSearchProvider;
use Domain\Rules\Support\Skills\RulesSkill;
use Domain\Rules\Support\States\RulesState;

final class RulesDomain extends Domain implements
    BaseStateProvider,
    LinkRecordProvider,
    McpToolProvider,
    NavigationProvider,
    PolicyProvider,
    SkillProvider,
    StateProvider
{
    use HasLinkRecords;
    use HasStates;

    /**
     * @return list<class-string<AgentState>>
     */
    public function baseStates(): array
    {
        return [RulesState::class];
    }

    /**
     * @return list<class-string<AgentState>>
     */
    public function states(): array
    {
        return [RulesState::class];
    }

    public function description(): string
    {
        return 'Project rules for agents';
    }

    /**
     * @return list<class-string<Domain>>
     */
    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->commands(RuleCommand::class)
            ->events(RuleApproved::class, RuleRefused::class, RuleRemoved::class)
            ->contracts(RuleEntity::class, RuleRepository::class)
            ->values(
                RuleFilters::class,
                RuleDetails::class,
                RuleList::class,
                RuleView::class,
                RuleStatus::class,
            )
            ->commands(ApproveRuleCommand::class, DenyRuleCommand::class)
            ->exceptions(RuleMissing::class, RuleNotProposed::class)
            ->build();
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                RulePolicy::class,
                [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Delete],
            ),
        ];
    }

    public function mcpTools(): array
    {
        return [
            RulesListTool::class,
            RuleReadTool::class,
            ProposeRuleTool::class,
        ];
    }

    public function mcpResources(): array
    {
        return [RulesResource::class];
    }

    public function overviewContributions(): array
    {
        return [ActiveRulesOverview::class];
    }

    /**
     * Rules are found in the command palette; the sidebar draws only the design's pages.
     */
    public function navigation(): array
    {
        return [NavigationItem::link('list', 'Rules', 'rules.list', Icon::Rules, position: 30)->offSidebar()];
    }

    public function linkRecords(): array
    {
        return [Rule::linkType() => RuleRecordProvider::class];
    }

    public function searchSources(): array
    {
        return [
            SearchSource::make(
                'rule',
                'Rules',
                Icon::Rules,
                RuleSearchAccess::class,
                RuleSearchProvider::class,
                RuleReferenceRecognizer::class,
            ),
        ];
    }

    public function skills(): array
    {
        return [RulesSkill::class];
    }
}
