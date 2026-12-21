<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Domain\Scripts\Language\ScriptLanguageGuide;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('script_language_read')]
#[UseWords('scripts.mcp.tools.read_language.done')]
#[Description('scripts.mcp.tools.read_language.description')]
final class ReadScriptLanguageTool extends JournalTool
{
    /**
     * Gives the script language in one page.
     */
    public function handle(): Response
    {
        return Response::text(ScriptLanguageGuide::text());
    }
}
