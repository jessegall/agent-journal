<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Mcp\JournalTool;
use Domain\Plugins\Mcp\Tools\Concerns\FindsPluginRun;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plugin_files_index')]
#[Policy(PluginCheckRun::class, Authorize::Read)]
#[Description('plugins.mcp.tools.index_files.description')]
final class IndexPluginFilesTool extends JournalTool
{
    use FindsPluginRun;

    /**
     * How many files a page holds.
     */
    private const int PAGE_SIZE = 500;

    /**
     * The paths of the files a check read, a page at a time, for an actor who may read it now.
     */
    public function handle(Request $request): Response
    {
        $folder = rtrim($request->string('folder')->toString(), '/');
        $page = max(1, $request->integer('page', 1));

        return $this->runIn($request)
            ->map(static fn (PluginCheckRun $run): Collection => self::filesOf($run, Option::fromValue($folder)))
            ->map(static fn (Collection $files): Response => Response::json([
                'items' => $files->forPage($page, self::PAGE_SIZE)->values()->all(),
                'page' => $page,
                'pageSize' => self::PAGE_SIZE,
                'total' => $files->count(),
            ]))
            ->getOrCall(static fn (): Response => Response::error(__('plugins.mcp.tools.read_check.missing')));
    }

    /**
     * The files the run read, in the folder when one is named.
     *
     * @param  PluginCheckRun  $run
     * @param  Option<string>  $folder
     * @return Collection<int, string>
     */
    private static function filesOf(PluginCheckRun $run, Option $folder = new None()): Collection
    {
        $files = new Collection($run->coverage->files);

        foreach ($folder as $name) {
            return $files->filter(str_starts_with(?, "{$name}/"))->values();
        }

        return $files;
    }

    /**
     * The plugin and the run, the folder and the page.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plugin' => $schema->string()->description(__('plugins.mcp.tools.read_check.plugin.description'))
                ->required(),
            'run' => $schema->string()->description(__('plugins.mcp.tools.read_check.run.description'))
                ->required(),
            'folder' => $schema->string()->description(__('plugins.mcp.tools.index_files.folder')),
            'page' => $schema->integer()->description(__('core.mcp.index_tool.page')),
        ];
    }
}
