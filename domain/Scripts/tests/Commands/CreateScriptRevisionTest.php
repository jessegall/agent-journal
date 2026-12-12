<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\CreateScriptRevision\CreateScriptRevisionCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Events\ScriptRevisionCreated;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsStore;

#[Tests(CreateScriptRevisionCommand::class)]
final class CreateScriptRevisionTest extends EngineTestCase
{
    private const string SOURCE = "ON PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n";

    private const string CHANGED = "ON PromptSubmitted\n  YIELD \"Read the diff twice.\"\nEND\n";

    public function test_the_working_copy_becomes_the_next_revision_and_the_source(): void
    {
        $actor = $this->actor();
        $script = $this->script($actor);
        $this->dispatch(new UpdateScriptCommand($script->id, UpdateScriptData::from(['workingCopy' => self::CHANGED])));
        $this->recordEvents();

        $first = $this->dispatch(new CreateScriptRevisionCommand($actor->getKey(), $script->id));
        $second = $this->dispatch(new CreateScriptRevisionCommand($actor->getKey(), $script->id));

        $this->assertSame(1, $first->number);
        $this->assertSame(2, $second->number);
        $this->assertSame(self::CHANGED, $first->source);
        $this->assertSame(self::CHANGED, Script::query()->findOrFail($script->id)->source);
        $this->assertRaised(ScriptRevisionCreated::class);
    }

    public function test_a_working_copy_that_does_not_compile_is_refused(): void
    {
        $actor = $this->actor();
        $script = $this->script($actor);
        $this->dispatch(new UpdateScriptCommand($script->id, UpdateScriptData::from(['workingCopy' => "ON Nowhere\nEND\n"])));
        $command = new CreateScriptRevisionCommand($actor->getKey(), $script->id);

        $this->assertThrows(fn () => $this->dispatch($command), ScriptRefused::class);
        $this->assertDatabaseCount('script_revisions', 0);
        $this->assertSame(self::SOURCE, Script::query()->findOrFail($script->id)->source);
    }

    private function script(Actor $actor): ScriptResource
    {
        return $this->domain(ScriptsStore::class)->create($actor, CreateScriptData::from([
            'name' => 'Review',
            'source' => self::SOURCE,
        ]));
    }
}
