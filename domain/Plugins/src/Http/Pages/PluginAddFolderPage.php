<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Http\Layouts\PluginAddPageLayout;
use Domain\Plugins\Http\Requests\PluginAddFolderRequest;
use Domain\Plugins\Models\Plugin;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Adds a plugin from a folder in the imports folder of the server.
 */
#[TypeScript]
#[Policy(Plugin::class, Authorize::Create)]
#[Route('/plugins/add/folder', 'plugins.add.folder')]
#[PageRequest(PluginAddFolderRequest::class)]
final class PluginAddFolderPage extends PluginAddPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'plugins/AddFolder';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeName(): string
    {
        return 'plugins.add.folder';
    }
}
