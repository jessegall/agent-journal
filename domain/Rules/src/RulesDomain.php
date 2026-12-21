<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Enums\Icon;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Http\Pages\RuleShowPage;
use Domain\Rules\Http\Pages\RulesIndexPage;
use Domain\Rules\Mcp\Tools\CreateRuleTool;
use Domain\Rules\Mcp\Tools\DeleteRuleTool;
use Domain\Rules\Mcp\Tools\IndexRulesTool;
use Domain\Rules\Mcp\Tools\UpdateRuleTool;
use Domain\Rules\Models\Rule;
use Domain\Rules\Overview\RuleOverviewSection;
use Override;

/**
 * The Rules domain: a standing instruction for the whole project.
 */
#[Registers(
    models: ['rule' => Rule::class],
    commands: [CreateRuleCommand::class, UpdateRuleCommand::class, DeleteRuleCommand::class],
    tools: [IndexRulesTool::class, CreateRuleTool::class, UpdateRuleTool::class, DeleteRuleTool::class],
    pages: [RulesIndexPage::class, RuleShowPage::class],
    extensions: [RuleOverviewSection::class],
)]
final readonly class RulesDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('rules.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('rules.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [InboxesDomain::class, AgentsDomain::class],
            optional: [CommentsDomain::class],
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
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'rules.index',
                __('rules.navigation.label'),
                Icon::Lines,
                section: NavigationSection::Knowledge,
                position: 30,
            ),
        );
    }
}
