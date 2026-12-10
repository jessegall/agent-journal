<?php

declare(strict_types=1);

namespace Domain\Skills;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Skills\Commands\CreateSkill\CreateSkillHandler;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillHandler;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillHandler;
use Domain\Skills\Mcp\Tools\CreateSkillTool;
use Domain\Skills\Mcp\Tools\DeleteSkillTool;
use Domain\Skills\Mcp\Tools\UpdateSkillTool;
use Domain\Skills\Models\Skill;

/**
 * The Skills domain: instructions an agent reads before a kind of work: a name, when to read it, and its Markdown body.
 */
final readonly class SkillsDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            CreateSkillHandler::class,
            UpdateSkillHandler::class,
            DeleteSkillHandler::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateSkillTool::class,
            UpdateSkillTool::class,
            DeleteSkillTool::class,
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
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['skill' => Skill::class];
    }

    public function searchProvider(): SearchProvider
    {
        return new SkillSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('skills.index', 'Skills', Icon::Skills),
        );
    }
}
