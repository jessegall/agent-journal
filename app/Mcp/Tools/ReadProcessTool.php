<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Shell\ProcessReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Override;

#[Description('Reads a process that was started with processes_start: whether it still runs, the code it ended with and the last lines it printed.')]
final class ReadProcessTool extends Tool
{
    private const int DEFAULT_LINES = 200;

    private const int LINES_LIMIT = 2000;

    protected string $name = 'processes_read';

    /**
     * Gives the process with the end of its output.
     */
    public function handle(Request $request, ProcessReader $processes): Response
    {
        $lines = min($request->integer('lines', self::DEFAULT_LINES), self::LINES_LIMIT);
        $process = $processes->read($request->string('process')->toString(), $lines);

        return Response::json($process);
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'process' => $schema->string()->description('The id of the process.')->required(),
            'lines' => $schema->integer()->description('How many of the last lines to read; 200 when left out, 2000 at most.'),
        ];
    }
}
