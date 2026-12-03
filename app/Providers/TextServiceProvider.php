<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\TranslatorAgentTextRenderer;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Records\Reads\Contracts\TextRepository as TextResolverContract;
use App\Records\Repositories\TextRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Core's text: reading any record's versioned text, with its routes for signed agents and signed-in users.
 */
final class TextServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->app->bind(TextResolverContract::class, TextRepository::class);
        $this->app->bind(AgentTextRenderer::class, TranslatorAgentTextRenderer::class);
    }

    public function boot(): void
    {
        $this->loadCoreRoutes('text/text.php');
    }
}
