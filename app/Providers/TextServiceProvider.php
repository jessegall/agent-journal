<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actors\Contracts\AgentTexts as AgentTextsContract;
use App\Agents\AgentTexts;
use App\Console\Commands\TextReadCommand;
use App\Console\Commands\TextSectionsCommand;
use App\Console\Commands\TextVersionCommand;
use App\Support\Concerns\LoadsCoreRoutes;
use App\Support\Lookups\RecordTextReader;
use App\Support\Reads\Contracts\TextLookup as TextResolverContract;
use Illuminate\Support\ServiceProvider;

/**
 * Core's text: reading any record's versioned text, with its routes for signed agents and signed-in users.
 */
final class TextServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->app->bind(TextResolverContract::class, RecordTextReader::class);
        $this->app->bind(AgentTextsContract::class, AgentTexts::class);
    }

    public function boot(): void
    {
        $this->loadCoreRoutes('text/text.php');

        if ($this->app->runningInConsole()) {
            $this->commands([TextVersionCommand::class, TextSectionsCommand::class, TextReadCommand::class]);
        }
    }
}
