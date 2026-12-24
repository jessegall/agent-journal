<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Option;
use App\Mcp\JournalTool;
use Domain\Plugins\Mcp\Tools\Concerns\FindsPluginRun;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\SnapshotFileReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plugin_files_read')]
#[Policy(PluginCheckRun::class, Authorize::Read)]
#[Description('plugins.mcp.tools.read_file.description')]
final class ReadPluginFileTool extends JournalTool
{
    use FindsPluginRun;

    /**
     * The most lines one call gives.
     */
    private const int LINES_LIMIT = 1000;

    public function __construct(private readonly SnapshotFileReader $files) {}

    /**
     * The numbered lines of one file as the check read it, for an actor who may read the check now. A file the check did
     * not read is answered as one that is not there.
     */
    public function handle(Request $request): Response
    {
        $path = $request->string('path')->toString();
        $first = max(1, $request->integer('line', 1));

        return $this->runIn($request)
            ->filter(static fn (PluginCheckRun $run): bool => in_array($path, $run->coverage->files, true))
            ->flatMap($this->files->textOf(?, $path))
            ->map(static fn (string $text): Response => Response::text(self::linesOf($text, $first)))
            ->getOrCall(static fn (): Response => Response::error(__('plugins.mcp.tools.read_file.missing')));
    }

    /**
     * The lines from the first one on, each after its number, and how many the file has when it goes on.
     */
    private static function linesOf(string $text, int $first): string
    {
        $all = new Collection(explode("\n", $text));

        $shown = $all->slice($first - 1, self::LINES_LIMIT)
            ->map(static fn (string $line, int $index): string => ($index + 1)."\t{$line}");

        $isWhole = $first + self::LINES_LIMIT > $all->count();

        $more = Option::when(! $isWhole, static fn (): string => __('plugins.mcp.tools.read_file.more', [
            'line' => $first + self::LINES_LIMIT,
            'lines' => $all->count(),
        ]));

        return $shown->concat([...$more])->implode("\n");
    }

    /**
     * The plugin and the run, the file and the line to begin at.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plugin' => $schema->string()->description(__('plugins.mcp.tools.read_check.plugin.description'))
                ->required(),
            'run' => $schema->string()->description(__('plugins.mcp.tools.read_check.run.description'))
                ->required(),
            'path' => $schema->string()->description(__('plugins.mcp.tools.read_file.path'))->required(),
            'line' => $schema->integer()->description(__('plugins.mcp.tools.read_file.line')),
        ];
    }
}
