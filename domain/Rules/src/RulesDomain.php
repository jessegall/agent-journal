<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Core\Actors\ActorsDomain;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\DeleteRule\DeleteRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Mcp\Tools\CreateRuleTool;
use Domain\Rules\Mcp\Tools\DeleteRuleTool;
use Domain\Rules\Mcp\Tools\UpdateRuleTool;
use Domain\Rules\Models\Rule;
use Domain\Rules\States\RulesRootState;

/**
 * The Rules domain: a standing instruction for the whole project.
 */
final readonly class RulesDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            ActorsDomain::class,
        ];
    }

    public function commands(): array
    {
        return [
            CreateRuleCommand::class,
            UpdateRuleCommand::class,
            DeleteRuleCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateRuleTool::class,
            UpdateRuleTool::class,
            DeleteRuleTool::class,
        ];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'rule' => Rule::class,
        ];
    }

    public function searchProvider(): SearchProvider
    {
        return new RuleSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [
            RulesRootState::class,
        ];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'rules.index',
                'Rules',
                Icon::Lines,
            ),
        );
    }

    public function childPages(): array
    {
        return [];
    }
}
