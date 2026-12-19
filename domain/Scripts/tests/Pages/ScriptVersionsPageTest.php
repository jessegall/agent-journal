<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Options\None;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Http\Pages\ScriptVersionsPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(ScriptVersionsPage::class)]
final class ScriptVersionsPageTest extends EngineTestCase
{
    private const string FIRST = "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n";

    private const string SECOND = "ON Journal.Agents.Hooks.StopRequested AS hook\n  SEND \"done\"\nEND\n";

    public function test_every_version_shows_newest_first_with_the_text_before_it(): void
    {
        $this->actor();

        $script = $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Versions', source: self::FIRST)),
        );

        $this->dispatch(
            new UpdateScriptCommand($script->id, None::create(), UpdateScriptData::new(source: self::SECOND)),
        );

        $this->get(route('scripts.versions', $script->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', 'versions')
            ->has('versions.versions', 2)
            ->where('versions.versions.0.number', 2)
            ->where('versions.versions.0.isCurrent', true)
            ->where('versions.versions.0.sourceBefore', self::FIRST)
            ->where('versions.versions.1.source', self::FIRST)
            ->etc());
    }

    public function test_turning_back_saves_the_older_version_as_the_newest(): void
    {
        $this->actor();

        $script = $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Versions', source: self::FIRST)),
        );

        $this->dispatch(
            new UpdateScriptCommand($script->id, None::create(), UpdateScriptData::new(source: self::SECOND)),
        );

        $this->post(route('scripts.update', $script->id), [
            'source' => self::FIRST,
            'baseSource' => self::SECOND,
        ])->assertRedirect();

        $this->assertDatabaseHas('scripts', [
            'id' => $script->id,
            'source' => self::FIRST,
        ]);

        $this->assertDatabaseCount('script_revisions', 3);
    }
}
