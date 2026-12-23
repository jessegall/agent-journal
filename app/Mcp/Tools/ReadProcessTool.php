<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('processes_read')]
#[UseWords('core.mcp.tools.read_process.done')]
#[Description('core.mcp.tools.read_process.description')]
final class ReadProcessTool extends JournalTool
{
    /**
     * The default lines.
     */
    private const int DEFAULT_LINES = 200;

    /**
     * The lines limit.
     */
    private const int LINES_LIMIT = 2000;

    /**
     * Gives the process with the end of its output, or says that it is gone.
     */
    public function handle(Request $request, ProcessReader $processes): Response
    {
        $lines = min($request->integer('lines', self::DEFAULT_LINES), self::LINES_LIMIT);

        try {
            $observation = $processes->read($request->string('process')->toString(), $lines);
        } catch (RecordMissing $missing) {
            return Response::error($missing->getMessage());
        }

        return Response::json($observation->detailsAt(now()));
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'process' => $schema->anyOf([$schema->integer()->min(1), $schema->string()])
                ->description(__('core.mcp.tools.read_process.process.description'))
                ->required(),
            'lines' => $schema->integer()->description(__('core.mcp.tools.read_process.lines.description')),
        ];
    }
}
