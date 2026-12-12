<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Core\Actors\ActorsDomain;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\CreateScriptRevision\CreateScriptRevisionCommand;
use Domain\Scripts\Commands\CreateScriptTestRun\CreateScriptTestRunCommand;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\Http\Pages\ScriptCompilationPage;
use Domain\Scripts\Http\Pages\ScriptTestPage;
use Domain\Scripts\Mcp\Tools\CreateScriptTestRunTool;
use Domain\Scripts\Mcp\Tools\CreateScriptTool;
use Domain\Scripts\Mcp\Tools\DeleteScriptTool;
use Domain\Scripts\Mcp\Tools\ReadScriptTool;
use Domain\Scripts\Mcp\Tools\UpdateScriptTool;
use Domain\Scripts\Models\Script;
use Domain\Scripts\States\ScriptsRootState;

/**
 * The Scripts domain: scripts in the script language, run for every agent's hooks and events.
 */
final readonly class ScriptsDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            ActorsDomain::class,
        ];
    }

    public function api(): string
    {
        return ScriptsApi::class;
    }

    public function commands(): array
    {
        return [
            CreateScriptCommand::class,
            UpdateScriptCommand::class,
            CreateScriptRevisionCommand::class,
            CreateScriptTestRunCommand::class,
            DeleteScriptCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateScriptTool::class,
            UpdateScriptTool::class,
            ReadScriptTool::class,
            DeleteScriptTool::class,
            CreateScriptTestRunTool::class,
        ];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'script' => Script::class,
        ];
    }

    public function searchProvider(): SearchProvider
    {
        return new ScriptSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [
            ScriptsRootState::class,
        ];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('scripts.index', 'Scripts', Icon::Command));
    }

    public function childPages(): array
    {
        return [
            ScriptPanelPageLayout::class => [
                ScriptCompilationPage::class,
                ScriptTestPage::class,
            ],
        ];
    }
}
