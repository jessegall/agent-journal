<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\JournalTool;
use Domain\Scripts\Data\ScriptReadingData;
use Domain\Scripts\Models\Script;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('scripts_read')]
#[Description('scripts.mcp.tools.read.description')]
#[Policy(Script::class, Authorize::Read)]
final class ReadScriptTool extends JournalTool
{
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
            'script' => $schema->string()->description(__('scripts.mcp.tools.read.script.description'))->required(),
        ];
    }
}
