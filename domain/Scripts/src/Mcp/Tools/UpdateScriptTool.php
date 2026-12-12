<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\ScriptReadingData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a script; what is left out stays.')]
final class UpdateScriptTool extends CommandTool
{
    protected string $name = 'scripts_update';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'script' => $schema->string()->description('The id of the script.')->required(),
            'name' => $schema->string()->description('A short name for the script.'),
            'workingCopy' => $schema->string()->description('The new text of the working copy: ON a trigger, its statements, END. It runs once a user saves it as a revision.'),
        ];
    }

    /**
     * The script as it is now, with the problems in its working copy.
     */
    protected function outputOf(mixed $result): mixed
    {
        assert($result instanceof ScriptResource);
        $script = Script::query()->findOrFail($result->id);

        return ScriptReadingData::from($script);
    }

    /**
     * The command to run: updates the script.
     */
    protected function commandFor(Request $request): Command
    {
        $data = UpdateScriptData::from($request);

        return new UpdateScriptCommand($request->string('script')->toString(), $data);
    }
}
