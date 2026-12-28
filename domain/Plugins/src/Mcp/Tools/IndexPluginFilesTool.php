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

    private const array RUN_COLUMNS = ['id', 'plugin_id', 'project_id', 'checkout_id', 'actor_id', 'grant_revision'];

    /**
     * The paths of the files a check read, a page at a time, for an actor who may read it now.
     */
    public function handle(Request $request): Response
    {
        $folder = Option::fromValue(rtrim($request->string('folder')->toString(), '/'));
        $page = max(1, $request->integer('page', 1));

        return $this->runIn($request, self::RUN_COLUMNS)
            ->map(self::pageOf(?, $page, $folder))
            ->getOrCall(static fn (): Response => Response::error(__('plugins.mcp.tools.read_check.missing')));
    }

    /**
     * The file page and how many files match in all.
     *
     * @param  PluginCheckRun  $run
     * @param  int  $page
     * @param  Option<string>  $folder
     * @return Response
     */
    private static function pageOf(PluginCheckRun $run, int $page, Option $folder = new None()): Response
    {
        $lastPage = intdiv(2_147_483_647, self::PAGE_SIZE);
        $offset = (min($page, $lastPage) - 1) * self::PAGE_SIZE;
        $files = $run->checkedFilePage($offset, self::PAGE_SIZE, $folder);

        return Response::json([
            'items' => $files['items'],
            'page' => $page,
            'pageSize' => self::PAGE_SIZE,
            'total' => $files['total'],
        ]);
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
