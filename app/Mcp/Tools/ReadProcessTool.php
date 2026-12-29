<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Models\Process;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[AlwaysLoaded]
#[Name('processes_read')]
#[Policy(Process::class, Authorize::Read)]
#[UseWords('core.mcp.tools.read_process.done')]
#[Description('core.mcp.tools.read_process.description')]
final class ReadProcessTool extends JournalTool
{
    private const int DEFAULT_LINES = 60;

    private const int LINES_LIMIT = 2000;

    /**
     * Gives the process with the end of its output, or says that it is gone.
     */
    public function handle(Request $request, ProcessReader $processes): Response
    {
        $lines = min($request->integer('lines', self::DEFAULT_LINES), self::LINES_LIMIT);

        $process = Process::query()->withReference($request->string('process')->toString())->withOutputEnd()->option()
            ->filter($this->allows(...));

        return $process
            ->map(static fn (Process $found): ProcessObservation => $processes->observationOf($found, $lines))
            ->map(static fn (ProcessObservation $seen): Response => Response::json($seen->detailsAt(now())))
            ->getOrCall(static fn (): Response => Response::error(RecordMissing::of(Process::class)->getMessage()));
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
