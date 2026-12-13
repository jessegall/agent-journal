<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use Domain\Core\Actors\ActorsDomain;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Mcp\Tools\CreateRuleTool;
use Domain\Rules\Mcp\Tools\DeleteRuleTool;
use Domain\Rules\Mcp\Tools\UpdateRuleTool;
use Domain\Rules\Models\Rule;
use Domain\Rules\States\RulesRootState;
use Override;

/**
 * The Rules domain: a standing instruction for the whole project.
 */
final readonly class RulesDomain implements Domain
{
    // ----------[ Registration ]----------

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                ActorsDomain::class,
            ],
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
        return [
            CreateRuleCommand::class,
            UpdateRuleCommand::class,
            DeleteRuleCommand::class,
        ];
    }

    #[Override]
    public function mcpTools(): array
    {
        return [
            CreateRuleTool::class,
            UpdateRuleTool::class,
            DeleteRuleTool::class,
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
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'rule' => Rule::class,
        ];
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
        return [
            RulesRootState::class,
        ];
    }

    /**
     * The domain's pages in the side navigation.
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('rules.index', 'Rules', Icon::Lines));
    }

    #[Override]
    public function pages(): array
    {
        return [];
    }
}
