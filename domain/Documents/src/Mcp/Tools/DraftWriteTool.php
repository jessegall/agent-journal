<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Mcp\Data\ToolResult;
use App\Mcp\Support\Text\TextPreview;
use App\Mcp\Tools\JournalWriteTool;
use Domain\Documents\Support\Mcp\Concerns\PublicationArguments;
use PhpOption\Option;

/**
 * @deprecated
 */
abstract class DraftWriteTool extends JournalWriteTool
{
    use PublicationArguments;

    /**
     * @param  Option<mixed>  $replied
     */
    final protected function present(Option $replied): ToolResult
    {
        $view = $replied->get();

        return ToolResult::succeeded([
            'doc_id' => $view->documentNumber,
            'edit_id' => $view->token,
            'expected_revision' => $view->version,
            'base_revision' => $view->baseRevisionNumber,
            'outline' => array_map(fn (string $line) => TextPreview::within($line, 80), $view->outline),
        ]);
    }
}
