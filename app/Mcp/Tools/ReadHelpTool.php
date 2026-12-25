<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpPage;
use App\Engine\Help\HelpSearchSource;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Gives an agent the text of a help page, the same one its user reads.
 */
#[Name('help_read')]
#[Description('core.mcp.tools.read_help.description')]
#[UseWords('core.mcp.tools.read_help.done')]
final class ReadHelpTool extends JournalTool
{
    /**
     * Gives the page, or every page there is for an id no page has.
     */
    public function handle(Request $request, HelpLibrary $library): Response
    {
        $named = $request->string('page')->toString();
        $id = Str::after($named, HelpSearchSource::TYPE.':');

        return $library->pageOf($id)
            ->map(static fn (HelpPage $page): Response => Response::text($page->text))
            ->getOrCall(static fn (): Response => self::unknownPage($named, $library));
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['page' => $schema->string()->description(__('core.mcp.tools.read_help.page.description'))->required()];
    }

    /**
     * The answer for an id no page has, with every id there is.
     */
    private static function unknownPage(string $named, HelpLibrary $library): Response
    {
        $ids = array_map(static fn (HelpPage $page): string => $page->id(), $library->pages());

        return Response::error(__('core.mcp.tools.read_help.unknown', [
            'page' => $named,
            'pages' => implode(', ', $ids),
        ]));
    }
}
