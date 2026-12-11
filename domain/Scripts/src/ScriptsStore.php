<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\ResourceStore;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;
use PhpOption\Option;

/**
 * The reads and writes of the Scripts domain.
 */
final readonly class ScriptsStore implements ResourceStore
{
    public function __construct(private CommandBus $commands) {}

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
     * The script with the id; fails when there is none.
     */
    public function findOrFail(string $id): Script
    {
        return Script::query()->findOrFail($id);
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
        return $this->commands->dispatch(new UpdateScriptCommand(
            $scriptId,
            $data,
        ));
    }

    /**
     * Deletes the script.
     */
    public function delete(Actor $actor, string $scriptId): void
    {
        $this->commands->dispatch(new DeleteScriptCommand($scriptId));
    }
}
