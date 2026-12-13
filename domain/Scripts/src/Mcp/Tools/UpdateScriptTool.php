<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\ScriptReadingData;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('scripts.mcp.tools.update.description')]
final class UpdateScriptTool extends CommandTool
{
    protected string $name = 'scripts_update';

    protected string $command = UpdateScriptCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'script' => $schema->string()->description(__('scripts.mcp.tools.update.script.description'))->required(),
            'name' => $schema->string()->description(__('scripts.mcp.tools.update.name.description')),
            'workingCopy' => $schema->string()->description(__('scripts.mcp.tools.update.working_copy.description')),
        ];
    }

    /**
     * The script as it is now, with the problems in its working copy.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        assert($result instanceof ScriptResource);

        $script = Script::query()->findOrFail($result->id);

        return ScriptReadingData::from($script);
    }
}
