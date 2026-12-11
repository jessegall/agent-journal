<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Events\ScriptUpdated;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsStore;

#[Tests(UpdateScriptCommand::class)]
final class UpdateScriptTest extends EngineTestCase
{
    private const string SAMPLE_CAREFUL_REVIEW = 'Careful review';

    public function test_the_parts_given_change(): void
    {
        $script = $this->script();
        $this->recordEvents();
        $data = new UpdateScriptData(name: self::SAMPLE_CAREFUL_REVIEW);

        $updated = $this->dispatch(new UpdateScriptCommand($this->actor()->getKey(), $script->id, $data));

        $this->assertSame(self::SAMPLE_CAREFUL_REVIEW, $updated->name);
        $this->assertSame($script->source, $updated->source);
        $this->assertRaised(ScriptUpdated::class);
    }

    public function test_a_source_that_does_not_read_is_refused(): void
    {
        $script = $this->script();
        $data = new UpdateScriptData(source: "ON Nowhere\nEND\n");
        $command = new UpdateScriptCommand($this->actor()->getKey(), $script->id, $data);

        $this->assertThrows(fn () => $this->dispatch($command), ScriptRefused::class);
    }

    private function script(): ScriptResource
    {
        $source = "ON PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n";

        return $this->domain(ScriptsStore::class)->create($this->actor(), new CreateScriptData('Review', $source));
    }
}
