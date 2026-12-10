<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Scripts;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Contracts\EditorInboxReader;
use App\Deprecated\Domains\ScriptCatalogue;
use App\Deprecated\Sessions\Contracts\AgentProfileReader;
use App\Deprecated\States\Contracts\ScriptMomentRunner;
use Illuminate\Support\Facades\Route;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

#[TestsMachinery(ScriptCatalogue::class)]
final class ScriptCatalogueTest extends TestCase
{
    protected static function bootedDomains(): array
    {
        return [];
    }

    public function test_core_boots_without_scripts_and_keeps_a_main_agent_profile(): void
    {
        $scripts = $this->app->make(ScriptMomentRunner::class);
        $catalogue = $this->app->make(ScriptCatalogue::class);
        $editors = $this->app->make(EditorInboxReader::class);
        $profiles = $this->app->make(AgentProfileReader::class);

        $this->assertFalse($scripts->hasMomentHandler('session'));
        $this->assertSame([], $catalogue->commands());
        $this->assertSame([], $catalogue->events());
        $this->assertNull($editors->currentForSubject('agent', ActorReference::forAgent('agent')));
        $this->assertFalse(Route::has('scripts.templates'));
        $this->assertSame('agent', $profiles->startableMainProfiles()->sole()->key->key);
    }
}
