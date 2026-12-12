<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use Domain\Scripts\Data\ScriptReadingData;
use Domain\Scripts\Models\Script;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Override;

#[Description('Reads a script: the source that runs, its working copy, the problems in the working copy with their lines, and the language in one page.')]
final class ReadScriptTool extends Tool
{
    protected string $name = 'scripts_read';

    /**
     * Gives the script with the check of its working copy.
     */
    public function handle(Request $request): Response
    {
        $scriptId = $request->string('script')->toString();
        $script = Script::query()->findOrFail($scriptId);

        return Response::json(ScriptReadingData::from($script));
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'script' => $schema->string()->description('The id of the script.')->required(),
        ];
    }
}
