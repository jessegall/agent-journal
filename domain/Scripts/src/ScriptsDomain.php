<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Actors\ActorsDomain;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\CreateScript\CreateScriptHandler;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptHandler;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptHandler;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Mcp\Tools\CreateScriptTool;
use Domain\Scripts\Mcp\Tools\DeleteScriptTool;
use Domain\Scripts\Mcp\Tools\UpdateScriptTool;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\States\ScriptsRootState;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The Scripts domain: scripts in the script language, run for every agent's hooks and events. The one way in for every other part.
 */
final readonly class ScriptsDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [ActorsDomain::class];
    }

    public function handlers(): array
    {
        return [
            CreateScriptHandler::class,
            UpdateScriptHandler::class,
            DeleteScriptHandler::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateScriptTool::class,
            UpdateScriptTool::class,
            DeleteScriptTool::class,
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
        return ['script' => Script::class];
    }

    public function searchProvider(): SearchProvider
    {
        return new ScriptSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [ScriptsRootState::class];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('scripts.index', 'Scripts', Icon::Command),
        );
    }

    // ----------[ Reads ]----------

    /**
     * The script with the id, or none.
     *
     * @return Option<Script>
     */
    public function find(string $id): Option
    {
        return Script::findById($id);
    }

    /**
     * Every saved script, as each agent's Scripts root runs them.
     *
     * @return list<Script>
     */
    public function scripts(): array
    {
        return Script::query()->newestFirst()->get()->all();
    }

    /**
     * The script with the id; fails when there is none.
     */
    public function findOrFail(string $id): Script
    {
        return Script::query()->withId($id)->firstOrFail();
    }

    /**
     * Every script, newest first, for a list page to page.
     *
     * @return Builder<Script>
     */
    public function listQuery(): Builder
    {
        return Script::query()->newestFirst();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a script.
     */
    public function create(Actor $actor, CreateScriptData $data): ScriptResource
    {
        return $this->commands->dispatch(new CreateScriptCommand($actor->getKey(), $data));
    }

    /**
     * Updates the script.
     */
    public function update(Actor $actor, string $scriptId, UpdateScriptData $data): ScriptResource
    {
        return $this->commands->dispatch(new UpdateScriptCommand($actor->getKey(), $scriptId, $data));
    }

    /**
     * Deletes the script.
     */
    public function delete(Actor $actor, string $scriptId): void
    {
        $this->commands->dispatch(new DeleteScriptCommand($actor->getKey(), $scriptId));
    }
}
