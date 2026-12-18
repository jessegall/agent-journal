<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;

/**
 * The reads and writes of the Scripts domain.
 */
final readonly class ScriptsApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The script with the id, or none.
     *
     * @param  string  $id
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
     * The scripts that belong to the record, newest first.
     *
     * @param  RecordReference  $record
     * @return list<Script>
     */
    public function scriptsOf(RecordReference $record): array
    {
        return Script::query()->boundTo($record)->newestFirst()->get()->values()->all();
    }

    /**
     * Creates a script.
     */
    public function create(CreateScriptData $data): ScriptResource
    {
        return $this->commands->dispatch(new CreateScriptCommand(None::create(), $data));
    }

    /**
     * Updates the script.
     */
    public function update(string $scriptId, UpdateScriptData $data): ScriptResource
    {
        return $this->commands->dispatch(new UpdateScriptCommand($scriptId, None::create(), $data));
    }

    /**
     * Deletes the script.
     */
    public function delete(string $scriptId): void
    {
        $this->commands->dispatch(new DeleteScriptCommand($scriptId));
    }
}
