<?php

declare(strict_types=1);

namespace Domain\Scripts\Mcp\Tools;

use App\Mcp\JournalTool;
use Domain\Scripts\Language\ScriptLanguageGuide;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('scripts.mcp.tools.read_language.description')]
final class ReadScriptLanguageTool extends JournalTool
{
    protected string $name = 'script_language_read';

    /**
     * Gives the script language in one page.
     */
    public function handle(): Response
    {
        return Response::text(ScriptLanguageGuide::text());
    }
}
