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
use Spatie\LaravelData\Optional;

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
     * @return Option<ScriptResource>
     */
    public function find(string $id): Option
    {
        return Script::findById($id)->map(static fn (Script $script): ScriptResource => $script->asResource());
    }

    /**
     * The script with the id; fails when there is none.
     */
    public function findOrFail(string $id): ScriptResource
    {
        return Script::query()->findOrFail($id)->asResource();
    }

    // ----------[ Writes ]----------

    /**
     * The scripts that belong to the record, newest first.
     *
     * @param  RecordReference  $record
     * @return list<ScriptResource>
     */
    public function scriptsOf(RecordReference $record): array
    {
        $scripts = Script::query()->boundTo($record)->newestFirst()->get();

        return $scripts->map(static fn (Script $script): ScriptResource => $script->asResource())->values()->all();
    }

    /**
     * Creates a script.
     */
    public function create(string $name, string $source): ScriptResource
    {
        $data = CreateScriptData::from([
            'name' => $name,
            'source' => $source,
        ]);

        return $this->commands->dispatch(new CreateScriptCommand(None::create(), $data));
    }

    /**
     * Updates the script.
     */
    public function update(
        string $scriptId,
        string|Optional $name = new Optional(),
        string|Optional $source = new Optional(),
    ): ScriptResource {
        $data = UpdateScriptData::from([
            'name' => $name,
            'source' => $source,
        ]);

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
