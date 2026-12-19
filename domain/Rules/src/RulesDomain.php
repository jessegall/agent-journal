<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\ExtensionProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Comments\CommentsDomain;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Http\Pages\RuleShowPage;
use Domain\Rules\Http\Pages\RulesIndexPage;
use Domain\Rules\Http\RuleCommentTarget;
use Domain\Rules\Mcp\Tools\CreateRuleTool;
use Domain\Rules\Mcp\Tools\DeleteRuleTool;
use Domain\Rules\Mcp\Tools\IndexRulesTool;
use Domain\Rules\Mcp\Tools\UpdateRuleTool;
use Domain\Rules\Models\Rule;
use Domain\Rules\States\RulesRootState;
use Override;

/**
 * The Rules domain: a standing instruction for the whole project.
 */
final readonly class RulesDomain implements Domain, ExtensionProvider, ScreenProvider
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
            required: [AgentsDomain::class, ActorsDomain::class],
            optional: [CommentsDomain::class],
        );
    }

    #[Override]
    public function api(): string
    {
        return RulesApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [CreateRuleCommand::class, UpdateRuleCommand::class, DeleteRuleCommand::class];
    }

    #[Override]
    public function tools(): array
    {
        return [IndexRulesTool::class, CreateRuleTool::class, UpdateRuleTool::class, DeleteRuleTool::class];
    }

    #[Override]
    public function extensions(): array
    {
        return [RuleCommentTarget::class];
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
    public function screens(): array
    {
        return [RulesIndexPage::class, RuleShowPage::class];
    }

    #[Override]
    public function recordTypes(): array
    {
        return ['rule' => Rule::class];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new RuleSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [RulesRootState::class];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('rules.index', __('rules.navigation.label'), Icon::Lines, section: NavigationSection::Knowledge, position: 30));
    }
}
