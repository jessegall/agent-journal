<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Events\ScriptUpdated;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsApi;
use Illuminate\Validation\ValidationException;
use PhpOption\None;
use PhpOption\Some;

#[Tests(UpdateScriptCommand::class)]
final class UpdateScriptTest extends EngineTestCase
{
    private const string SAMPLE_CAREFUL_REVIEW = 'Careful review';

    private const string BROKEN_SOURCE = "ON Nowhere\nEND\n";

    private const string CHANGED_SOURCE = "ON Journal.Agents.Hooks.PromptSubmitted\n  SEND \"Read the diff twice.\"\nEND\n";

    public function test_the_segments_given_change(): void
    {
        $script = $this->script();

        $this->recordEvents();

        $data = UpdateScriptData::from(['name' => self::SAMPLE_CAREFUL_REVIEW]);

        $updated = $this->dispatch(new UpdateScriptCommand($script->id, None::create(), $data));

        $this->assertSame(self::SAMPLE_CAREFUL_REVIEW, $updated->name);
        $this->assertSame($script->source, $updated->source);
        $this->assertRaised(ScriptUpdated::class);
    }

    public function test_a_changed_source_becomes_the_next_revision(): void
    {
        $script = $this->script();
        $dataData = UpdateScriptData::from(['source' => self::CHANGED_SOURCE]);

        $this->dispatch(new UpdateScriptCommand($script->id, None::create(), $dataData));

        $this->assertSame(self::CHANGED_SOURCE, Script::query()->findOrFail($script->id)->source);

        $this->assertDatabaseHas('script_revisions', [
            'script_id' => $script->id,
            'number' => 2,
            'source' => self::CHANGED_SOURCE,
        ]);
    }

    public function test_the_same_source_makes_no_revision(): void
    {
        $script = $this->script();
        $data = UpdateScriptData::from(['source' => $script->source]);

        $this->dispatch(new UpdateScriptCommand($script->id, None::create(), $data));

        $this->assertDatabaseCount('script_revisions', 1);
    }

    public function test_a_source_that_gives_a_shared_store_another_type_is_refused(): void
    {
        $this->actor();

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Counting',
            'source' => "GLOBAL STORE reviews = 0\n\nON Journal.Agents.Hooks.StopRequested\n  STOP\nEND\n",
        ]));

        $labelling = $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Labelling',
            'source' => "ON Journal.Agents.Hooks.StopRequested\n  STOP\nEND\n",
        ]));

        $changed = UpdateScriptData::from(['source' => "GLOBAL STORE reviews = \"none\"\n\nON Journal.Agents.Hooks.StopRequested\n  STOP\nEND\n"]);

        $this->assertThrows(fn () => $this->dispatch(new UpdateScriptCommand($labelling->id, None::create(), $changed)), ScriptRefused::class);
    }

    public function test_a_source_that_does_not_read_is_refused(): void
    {
        $script = $this->script();
        $data = UpdateScriptData::from(['source' => "ON Nowhere\nEND\n"]);
        $command = new UpdateScriptCommand($script->id, None::create(), $data);

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
        $this->assertDatabaseCount('script_revisions', 1);
    }

    public function test_a_save_over_a_version_saved_after_the_writer_started_is_refused_and_keeps_both(): void
    {
        $script = $this->script();
        $started = $script->source;
        $firstChange = UpdateScriptData::from(['source' => "ON Journal.Agents.Hooks.StopRequested\n  SEND \"theirs\"\nEND\n"]);
        $secondChange = UpdateScriptData::from(['source' => "ON Journal.Agents.Hooks.StopRequested\n  SEND \"mine\"\nEND\n"]);

        $this->dispatch(new UpdateScriptCommand($script->id, new Some($started), $firstChange));

        $this->assertThrows(fn () => $this->dispatch(new UpdateScriptCommand($script->id, new Some($started), $secondChange)), ScriptRefused::class);
        $this->assertDatabaseHas('scripts', ['id' => $script->id, 'source' => $firstChange->source]);
    }

    private function script(): ScriptResource
    {
        $source = "ON Journal.Agents.Hooks.PromptSubmitted\n  SEND \"Read the diff.\"\nEND\n";

        $this->actor();

        return $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Review',
            'source' => $source,
        ]));
    }

    public function test_a_change_by_somebody_but_the_creator_of_its_record_is_refused(): void
    {
        $this->actor();

        $data = CreateScriptData::from([
            'name' => 'Bound',
            'source' => "ON Journal.Agents.Hooks.StopRequested\n  STOP\nEND\n",
        ]);

        $script = $this->dispatch(new CreateScriptCommand(new Some('profile:01ARZ3NDEKTSV4RRFFQ69G5FAV'), $data));

        $this->actor();

        $changed = UpdateScriptData::from(['name' => 'Taken']);

        $this->assertThrows(fn () => $this->dispatch(new UpdateScriptCommand($script->id, None::create(), $changed)), ScriptRefused::class);
    }
}
