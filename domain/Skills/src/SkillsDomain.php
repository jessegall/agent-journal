<?php

declare(strict_types=1);

namespace Domain\Skills;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\CreateSkill\CreateSkillHandler;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillHandler;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillHandler;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Mcp\Tools\CreateSkillTool;
use Domain\Skills\Mcp\Tools\DeleteSkillTool;
use Domain\Skills\Mcp\Tools\UpdateSkillTool;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The Skills domain: instructions an agent reads before a kind of work: a name, when to read it, and its Markdown body. The one way in for every other part.
 */
final readonly class SkillsDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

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

    // ----------[ Reads ]----------

    /**
     * The skill with the id, if there is one.
     *
     * @return Option<Skill>
     */
    public function find(string $id): Option
    {
        return Skill::findById($id);
    }

    /**
     * Gives the skill with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Skill
    {
        return Skill::query()->withId($id)->firstOrFail();
    }

    /**
     * Every skill, newest number first, for a list page to page.
     *
     * @return Builder<Skill>
     */
    public function listQuery(): Builder
    {
        return Skill::query()->newestNumberFirst();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a skill for the actor and gives back its resource.
     */
    public function create(Actor $actor, CreateSkillData $data): SkillResource
    {
        return $this->commands->dispatch(new CreateSkillCommand($actor->getKey(), $data));
    }

    /**
     * Updates the skill and gives back its resource.
     */
    public function update(Actor $actor, string $skillId, UpdateSkillData $data): SkillResource
    {
        return $this->commands->dispatch(new UpdateSkillCommand($actor->getKey(), $skillId, $data));
    }

    /**
     * Deletes the skill.
     */
    public function delete(Actor $actor, string $skillId): void
    {
        $this->commands->dispatch(new DeleteSkillCommand($actor->getKey(), $skillId));
    }
}
