<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\TranslatorAgentTextRenderer;
use App\Deprecated\Providers\Concerns\LoadsCoreRoutes;
use Illuminate\Support\ServiceProvider;

/**
 * Core's text: reading any record's versioned text, with its routes for signed agents and signed-in users.
 *
 * @deprecated
 */
final class TextServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->app->bind(AgentTextRenderer::class, TranslatorAgentTextRenderer::class);
    }

    public function boot(): void
    {
        $this->loadCoreRoutes('text/text.php');
    }
}
