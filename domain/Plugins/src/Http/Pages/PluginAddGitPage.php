<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Http\Layouts\PluginAddPageLayout;
use Domain\Plugins\Http\Requests\PluginAddGitRequest;
use Domain\Plugins\Models\Plugin;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Adds a plugin from one commit of a Git repository.
 */
#[TypeScript]
#[Policy(Plugin::class, Authorize::Create)]
#[Route('/plugins/add/git', 'plugins.add.git')]
#[PageRequest(PluginAddGitRequest::class)]
final class PluginAddGitPage extends PluginAddPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'plugins/AddGit';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeName(): string
    {
        return 'plugins.add.git';
    }
}
