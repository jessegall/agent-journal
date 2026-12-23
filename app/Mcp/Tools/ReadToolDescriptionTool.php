<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Drivers;
use App\Mcp\Attributes\KeptByEveryProfile;
use App\Mcp\Attributes\UseWords;
use App\Mcp\Data\ToolDescriptionData;
use App\Mcp\JournalTool;
use App\Mcp\ToolListHistory;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Gives the description of a tool as it is now, for an agent whose session keeps the one it once loaded. Every
 * profile keeps it, as the notice about changed tools names it to any agent.
 */
#[Name(self::NAME)]
#[KeptByEveryProfile]
#[UseWords('core.mcp.tools.read_tool_description.done')]
#[Description('core.mcp.tools.read_tool_description.description')]
final class ReadToolDescriptionTool extends JournalTool
{
    /**
     * The name an agent calls it by.
     */
    public const string NAME = 'tool_descriptions_read';

    /**
     * Gives what the tool does and what each of its inputs takes.
     */
    public function handle(Request $request, ToolListHistory $history): Response
    {
        $name = Drivers\JournalTool::nameOf($request->string('tool')->toString());

        return $history->descriptionOf($name)
            ->map(static fn (ToolDescriptionData $description): Response => Response::json([
                'tool' => $name,
                'purpose' => $description->purpose,
                'inputs' => $description->inputs,
            ]))
            ->getOrCall(static fn (): Response => Response::error(
                __('core.mcp.tools.read_tool_description.unknown', ['tool' => $name]),
            ));
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'tool' => $schema->string()
                ->description(__('core.mcp.tools.read_tool_description.tool.description'))
                ->required(),
        ];
    }
}
